// Знаходить .js/.jsx файли в resources/s3d, недосяжні (за реальним використанням
// прив'язки, а не просто фактом import) з resources/s3d/s3d/scripts/index-app.js.
// Запуск: node .ai-plans/find-unused-s3d-scripts.js   (з кореня репозиторію)
// Див. .ai-plans/S3D-UNUSED-SCRIPTS-ANALYSIS.md для контексту, методики та
// відомих обмежень цього аналізатора.

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const S3D_ROOT = path.join(ROOT, 'resources/s3d');

const ALIASES = {
  '@s3d2': path.join(S3D_ROOT, 's3d2'),
  '@s3d': path.join(S3D_ROOT, 's3d'),
  '@static': path.join(S3D_ROOT, 'static'),
  '@node_modules': path.join(ROOT, 'node_modules'),
};

const ENTRY = path.join(S3D_ROOT, 's3d/scripts/index-app.js');
const SCRIPT_EXT = ['.js', '.jsx', '.ts', '.tsx'];

function isScriptFile(f) {
  return SCRIPT_EXT.some(ext => f.endsWith(ext));
}

function tryResolve(basePath) {
  const candidates = [];
  if (SCRIPT_EXT.some(ext => basePath.endsWith(ext))) {
    candidates.push(basePath);
  } else {
    for (const ext of SCRIPT_EXT) candidates.push(basePath + ext);
    for (const ext of SCRIPT_EXT) candidates.push(path.join(basePath, 'index' + ext));
  }
  candidates.push(basePath);
  if (!basePath.endsWith('.json')) candidates.push(basePath + '.json');
  for (const c of candidates) {
    if (fs.existsSync(c) && fs.statSync(c).isFile()) return c;
  }
  return null;
}

function resolveSpecifier(spec, fromFile) {
  let resolvedBase = null;
  if (spec.startsWith('.')) {
    resolvedBase = path.resolve(path.dirname(fromFile), spec);
  } else {
    for (const alias of Object.keys(ALIASES)) {
      if (spec === alias || spec.startsWith(alias + '/')) {
        resolvedBase = path.join(ALIASES[alias], spec.slice(alias.length));
        break;
      }
    }
  }
  if (!resolvedBase) return { external: true };
  const resolved = tryResolve(resolvedBase);
  if (!resolved) return { unresolved: true, resolvedBase };
  return { file: path.normalize(resolved) };
}

// --- single-pass tokenizer: comments / plain strings / template literals / regex literals ---
// Produces two length-preserving views of the same source:
//   forEdges - comments blanked, everything else (strings/templates/regex) kept verbatim
//              (used to regex-match import/export/require statements, which need real quotes)
//   forUsage - comments AND plain '...'/"..." strings AND regex literals blanked, template
//              literals kept verbatim (used to check whether an imported binding is actually
//              referenced anywhere in the file)
// A hand-rolled quote-pair scanner without regex-literal awareness breaks on code like
// `.replace(/'|"/g, '')` - the quote chars *inside* the regex desync all quote-pairing for the
// rest of the file. Distinguishing regex-literal `/` from division `/` needs a (heuristic)
// look at the preceding significant token, so comments/strings/regex are all handled together
// here in one pass that tracks that state.
function tokenize(src) {
  const n = src.length;
  const forEdges = [];
  const forUsage = [];
  let lastSig = ''; // last non-whitespace significant char emitted, for regex-vs-division

  function regexAllowedHere() {
    if (lastSig === '') return true;
    return '([{,;:=!&|?+-*%^~<>'.includes(lastSig);
  }

  let i = 0;
  while (i < n) {
    const c = src[i];
    const c2 = i + 1 < n ? src[i + 1] : '';

    if (c === '/' && c2 === '/') {
      while (i < n && src[i] !== '\n') { forEdges.push(' '); forUsage.push(' '); i++; }
      continue;
    }
    if (c === '/' && c2 === '*') {
      forEdges.push('  '); forUsage.push('  '); i += 2;
      while (i < n && !(src[i] === '*' && src[i + 1] === '/')) {
        const ch = src[i] === '\n' ? '\n' : ' ';
        forEdges.push(ch); forUsage.push(ch); i++;
      }
      if (i < n) { forEdges.push('  '); forUsage.push('  '); i += 2; }
      continue;
    }
    if (c === '"' || c === "'") {
      const quote = c;
      let buf = c;
      i++;
      while (i < n && src[i] !== quote) {
        if (src[i] === '\\' && i + 1 < n) { buf += src[i] + src[i + 1]; i += 2; continue; }
        buf += src[i]; i++;
      }
      if (i < n) { buf += src[i]; i++; }
      forEdges.push(buf);
      forUsage.push(buf.replace(/[^\n]/g, ' '));
      lastSig = quote;
      continue;
    }
    if (c === '`') {
      let buf = c;
      i++;
      while (i < n && src[i] !== '`') {
        if (src[i] === '\\' && i + 1 < n) { buf += src[i] + src[i + 1]; i += 2; continue; }
        buf += src[i]; i++;
      }
      if (i < n) { buf += src[i]; i++; }
      forEdges.push(buf);
      forUsage.push(buf); // keep template literal content - it commonly holds real ${binding(...)} calls
      lastSig = '`';
      continue;
    }
    if (c === '/' && regexAllowedHere()) {
      let j = i + 1;
      let inClass = false;
      let ok = false;
      while (j < n) {
        if (src[j] === '\\') { j += 2; continue; }
        if (src[j] === '\n') break;
        if (src[j] === '[') { inClass = true; j++; continue; }
        if (src[j] === ']') { inClass = false; j++; continue; }
        if (src[j] === '/' && !inClass) { ok = true; break; }
        j++;
      }
      if (ok) {
        let end = j + 1;
        while (end < n && /[a-z]/i.test(src[end])) end++;
        const buf = src.slice(i, end);
        forEdges.push(buf);
        forUsage.push(buf.replace(/[^\n]/g, ' '));
        lastSig = '/';
        i = end;
        continue;
      }
      // no closing '/' before EOL - not actually a regex literal, fall through as division/operator
    }
    forEdges.push(c);
    forUsage.push(c);
    if (!/\s/.test(c)) lastSig = c;
    i++;
  }
  return { forEdges: forEdges.join(''), forUsage: forUsage.join('') };
}

function parseBindingsFromClause(clause) {
  clause = clause.trim();
  if (!clause) return [];
  const nsMatch = clause.match(/^\*\s+as\s+([A-Za-z_$][\w$]*)$/);
  if (nsMatch) return [nsMatch[1]];
  const bindings = [];
  const braceIdx = clause.indexOf('{');
  if (braceIdx === -1) {
    const def = clause.replace(/,/g, '').trim();
    if (def) bindings.push(def);
    return bindings;
  }
  const defPart = clause.slice(0, braceIdx).replace(/,/g, '').trim();
  if (defPart) bindings.push(defPart);
  const innerMatch = clause.match(/\{([^}]*)\}/);
  if (innerMatch) {
    innerMatch[1].split(',').forEach(item => {
      item = item.trim();
      if (!item) return;
      const asMatch = item.match(/^(?:type\s+)?(\S+)\s+as\s+(\S+)$/);
      if (asMatch) bindings.push(asMatch[2]);
      else bindings.push(item.replace(/^type\s+/, ''));
    });
  }
  return bindings;
}

// returns { edges: [{kind, specifier, bindings|null}], usageContent: string }
// `clean` is forEdges (comments blanked, strings/templates/regex intact) - used to find the
// edges themselves. `usage` is forUsage (comments+strings+regex blanked, templates intact) -
// each matched edge span is blanked there too, so the import declaration itself never counts
// as a "usage" of its own binding.
function parseEdges(clean, usage) {
  const edges = [];
  const spans = [];

  // side-effect only: import 'x';
  const SIDE_EFFECT_RE = /import\s+['"]([^'"]+)['"]/g;
  // import ... from 'x'  (clause can't contain ';' - prevents swallowing an adjacent
  // semicolon-terminated side-effect import that has no "from" of its own)
  const FROM_RE = /import\s+([^;]*?)\s+from\s+['"]([^'"]+)['"]/g;
  // export ... from 'x' (barrel re-export) - always live
  const EXPORT_FROM_RE = /export\s+([^;]*?)\s+from\s+['"]([^'"]+)['"]/g;
  // dynamic import('x') (comments already blanked by tokenizer, so plain pattern is enough)
  const DYNAMIC_RE = /import\s*\(\s*['"]([^'"]+)['"]/g;
  const REQUIRE_RE = /require\s*\(\s*['"]([^'"]+)['"]\s*\)/g;

  let m;

  FROM_RE.lastIndex = 0;
  while ((m = FROM_RE.exec(clean))) {
    edges.push({ kind: 'static', specifier: m[2], bindings: parseBindingsFromClause(m[1]) });
    spans.push([m.index, m.index + m[0].length]);
  }

  EXPORT_FROM_RE.lastIndex = 0;
  while ((m = EXPORT_FROM_RE.exec(clean))) {
    edges.push({ kind: 'reexport', specifier: m[2], bindings: null });
    spans.push([m.index, m.index + m[0].length]);
  }

  SIDE_EFFECT_RE.lastIndex = 0;
  while ((m = SIDE_EFFECT_RE.exec(clean))) {
    const start = m.index;
    const end = m.index + m[0].length;
    const overlaps = spans.some(([s, e]) => start < e && end > s);
    if (overlaps) continue;
    edges.push({ kind: 'sideeffect', specifier: m[1], bindings: null });
    spans.push([start, end]);
  }

  DYNAMIC_RE.lastIndex = 0;
  while ((m = DYNAMIC_RE.exec(clean))) {
    edges.push({ kind: 'dynamic', specifier: m[1], bindings: null });
    spans.push([m.index, m.index + m[0].length]);
  }

  REQUIRE_RE.lastIndex = 0;
  while ((m = REQUIRE_RE.exec(clean))) {
    edges.push({ kind: 'require', specifier: m[1], bindings: null });
    spans.push([m.index, m.index + m[0].length]);
  }

  // blank out all matched edge spans in the usage-check content, so an import declaration
  // line never counts as a "usage" of the binding it declares
  const chars = usage.split('');
  for (const [s, e] of spans) {
    for (let i = s; i < e; i++) if (chars[i] !== '\n') chars[i] = ' ';
  }
  const usageContent = chars.join('');

  return { edges, usageContent };
}

function escapeRegex(s) {
  return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function isUsed(binding, blankedContent) {
  const re = new RegExp('(?<![\\w$])' + escapeRegex(binding) + '(?![\\w$])', 'g');
  let m;
  while ((m = re.exec(blankedContent))) {
    const idx = m.index;
    if (blankedContent[idx - 1] === '.') {
      // single-dot: property access on some other object (e.g. `config.header.logo`) -
      // not a reference to the imported binding. Triple-dot (spread/rest, `...binding`)
      // IS a real usage though, so don't exclude that case.
      const isSpread = blankedContent[idx - 2] === '.' && blankedContent[idx - 3] === '.';
      if (!isSpread) continue;
    }
    return true;
  }
  return false;
}

const visited = new Map(); // file -> [{specifier, target, kind, live, bindings}]
const deadEdges = []; // edges that were imported but never invoked/used
const unresolved = [];

function visit(file) {
  const norm = path.normalize(file);
  if (visited.has(norm)) return;
  visited.set(norm, []); // mark early to break cycles
  if (!fs.existsSync(norm)) return;
  const raw = fs.readFileSync(norm, 'utf8');
  const { forEdges, forUsage } = tokenize(raw);
  const { edges, usageContent } = parseEdges(forEdges, forUsage);

  const results = [];
  for (const edge of edges) {
    const r = resolveSpecifier(edge.specifier, norm);
    if (r.external) continue;
    if (r.unresolved) {
      unresolved.push({ from: norm, specifier: edge.specifier, resolvedBase: r.resolvedBase });
      continue;
    }
    let live;
    if (edge.bindings === null) {
      live = true; // side-effect / dynamic / require / reexport - always executes
    } else if (edge.bindings.length === 0) {
      live = false; // e.g. "import {} from 'x'" - nothing bound, nothing used
    } else {
      live = edge.bindings.some(b => isUsed(b, usageContent));
    }

    results.push({ specifier: edge.specifier, target: r.file, kind: edge.kind, live, bindings: edge.bindings });

    if (!live) {
      deadEdges.push({ from: norm, target: r.file, specifier: edge.specifier, bindings: edge.bindings });
      continue;
    }
    if (isScriptFile(r.file)) {
      visit(r.file);
    }
  }
  visited.set(norm, results);
}

visit(ENTRY);

function walk(dir, out) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) walk(full, out);
    else if (SCRIPT_EXT.some(ext => entry.name.endsWith(ext))) out.push(path.normalize(full));
  }
}

const allScriptFiles = [];
walk(S3D_ROOT, allScriptFiles);

const visitedSet = new Set([...visited.keys()]);
const rel = f => f.replace(ROOT.replace(/\//g, '\\') + '\\', '').replace(/\\/g, '/');

const unusedFiles = allScriptFiles.filter(f => !visitedSet.has(f));

console.log('=== SUMMARY ===');
console.log('Total script files:', allScriptFiles.length);
console.log('Reached via LIVE edges from index-app.js:', visitedSet.size);
console.log('Unused candidates:', unusedFiles.length);

console.log('\n=== UNRESOLVED SPECIFIERS ===');
for (const u of unresolved) console.log(`${rel(u.from)}  ->  "${u.specifier}"  (tried: ${u.resolvedBase})`);

console.log('\n=== DEAD EDGES (imported but binding never referenced elsewhere) ===');
for (const d of deadEdges) {
  console.log(`${rel(d.from)}  -- imports "${d.specifier}" [${d.bindings.join(', ') || '(none)'}] --> ${rel(d.target)}  (UNUSED BINDING)`);
}

console.log('\n=== UNUSED CANDIDATE FILES ===');
for (const f of unusedFiles.sort()) console.log(rel(f));
