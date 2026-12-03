(function () {
    'use strict';

    var SPEED = { idle: 0.0008, hover: 0.003 };

    var FRAG = [
        '#define TAU 6.28318530718',
        'uniform float iTime;',
        'uniform vec3 iResolution;',

        'float rand(vec2 n){return fract(sin(dot(n,vec2(12.9898,4.1414)))*43758.5453);}',

        'float noise(vec2 p){',
        '  vec2 ip=floor(p);vec2 u=fract(p);',
        '  u=u*u*(3.0-2.0*u);',
        '  return mix(mix(rand(ip),rand(ip+vec2(1,0)),u.x),mix(rand(ip+vec2(0,1)),rand(ip+vec2(1,1)),u.x),u.y);',
        '}',

        'float fbm(vec2 p,int o){',
        '  float s=0.,m=0.,a=.5;',
        '  if(o>=1){s+=a*noise(p);m+=a;a*=.5;p*=2.;}',
        '  if(o>=2){s+=a*noise(p);m+=a;a*=.5;p*=2.;}',
        '  if(o>=3){s+=a*noise(p);m+=a;a*=.5;p*=2.;}',
        '  if(o>=4){s+=a*noise(p);m+=a;}',
        '  return s/m;',
        '}',

        'vec3 pal(float t,vec3 a,vec3 b,vec3 c,vec3 d){return a+b*cos(TAU*(c*t+d));}',
        'float luma(vec3 col){return dot(col,vec3(0.299,0.587,0.114));}',

        'void mainImage(out vec4 fc,in vec2 fc_){',
        '  float mr=min(iResolution.x,iResolution.y);',
        '  vec2 uv=(fc_*2.-iResolution.xy)/mr*1.5;',
        '  float t=iTime;',
        '  float l=dot(uv,uv);',
        '  if(l>2.5){fc=vec4(0.);return;}',
        '  float sm=smoothstep(1.02,.98,l);',
        '  float d=sm*l*l*l*2.;',
        '  vec3 norm=normalize(vec3(uv,.7-d));',
        '  float nx=fbm(uv*2.+t*.4+25.69,4);',
        '  float ny=fbm(uv*2.+t*.4+86.31,4);',
        '  float n=fbm(uv*3.+2.*vec2(nx,ny),3);',
        '  vec3 col=vec3(n*.5+.25);',
        '  float a=atan(uv.y,uv.x)/TAU+t*.1;',
        '  col*=pal(a,vec3(.3),vec3(.5),vec3(1.),vec3(0.,.8,.8));',
        '  col*=2.;',
        '  vec3 cd=abs(col);',
        '  vec3 c=col*d;',
        '  c+=(c*.5+vec3(1.)-luma(c))*vec3(max(0.,pow(dot(norm,vec3(0,0,-1)),5.)*3.));',
        '  float g=1.5*smoothstep(.6,1.,fbm(norm.xy*3./(1.+norm.z),2))*d;',
        '  c+=g;',
        '  col=c+col*pow((1.-smoothstep(1.,.98,l)-pow(max(0.,length(uv)-1.),.2))*2.,4.);',
        '  float f=fbm(normalize(uv)*2.+t,2)+.1;',
        '  uv*=f+.1;uv*=.5;l=dot(uv,uv);',
        '  vec3 ins=normalize(cd)+.1;',
        '  float ind=.2+pow(smoothstep(0.,1.5,sqrt(l))*48.,.25);',
        '  ind*=ind*ind*ind;ind=1./ind;ins*=ind;',
        '  col+=ins*ins*sm*smoothstep(.7,1.,ind);',
        '  col+=abs(norm)*(1.-d)*sm*.25;',
        '  fc=vec4(col,sm);',
        '}',

        'void main(){mainImage(gl_FragColor,gl_FragCoord.xy);}'
    ].join('\n');

    var VERT = 'void main(){gl_Position=vec4(position,1.0);}';

    function getSafePixelRatio() {
        var rawDpr = window.devicePixelRatio || 1;
        var isMobile = window.matchMedia('(pointer: coarse), (max-width: 768px)').matches;

        // Keep high-density rendering, but cap DPR on mobile to avoid GPU overload.
        var maxDpr = isMobile ? 3 : 4;
        return Math.min(rawDpr, maxDpr);
    }

    function init() {
        var toggle = document.getElementById('ai-chat-toggle');
        var chat   = document.getElementById('ai-chat');

        if (!toggle || !chat || typeof THREE === 'undefined') return;

        var w = toggle.getBoundingClientRect().width || 64;
        var h = toggle.getBoundingClientRect().height || 64;

        // Scene
        var scene    = new THREE.Scene();
        var camera   = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
        var canvas   = document.createElement('canvas');
        var context  = canvas.getContext('webgl', { alpha: true, antialias: true });
        var renderer = new THREE.WebGLRenderer({ canvas: canvas, context: context });

        var bufferSize = new THREE.Vector2();
        var dpr = getSafePixelRatio();
        renderer.setPixelRatio(dpr);
        renderer.setSize(w, h, false);
        renderer.getDrawingBufferSize(bufferSize);
        renderer.setClearColor(0x000000, 0);

        canvas.style.cssText = [
            'position:absolute',
            'inset:0',
            'width:100%',
            'height:100%',
            'border-radius:50%',
            'pointer-events:none',
            'display:block',
        ].join(';');

        var uniforms = {
            iTime:       { value: 0 },
            iResolution: { value: new THREE.Vector3(bufferSize.x, bufferSize.y, 1) },
        };

        var material = new THREE.ShaderMaterial({
            vertexShader:   VERT,
            fragmentShader: FRAG,
            uniforms:       uniforms,
            transparent:    true,
        });

        scene.add(new THREE.Mesh(new THREE.PlaneGeometry(2, 2), material));

        // Remove icon, inject canvas
        toggle.innerHTML = '';
        toggle.style.background  = 'none';
        toggle.style.position    = 'relative';
        toggle.style.overflow    = 'hidden';
        toggle.insertAdjacentHTML('beforeend', `
            <svg class="s3d-ctr__audio-canvas-wrap-icon" width="200" height="200" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <filter id="s3dblurFilter" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur in="SourceGraphic" stdDeviation="10"></feGaussianBlur>
                    </filter>
                </defs>

                <circle cx="100" cy="100" r="50" fill="white" filter="url(#s3dblurFilter)"></circle>
            </svg>
        `);
        toggle.appendChild(canvas);

        // State
        var speed   = SPEED.idle;
        var stopped = false;
        var rafId;

        function animate(time) {
            rafId = requestAnimationFrame(animate);
            if (stopped) return;
            uniforms.iTime.value = time * speed;
            renderer.render(scene, camera);
        }
        animate(0);
        
        toggle.addEventListener('mouseenter', function () {
            if (!stopped) speed = SPEED.hover;
        });
        toggle.addEventListener('mouseleave', function () {
            speed = SPEED.idle;
        });

        // Pause when tab is hidden
        document.addEventListener('visibilitychange', function () {
            speed = document.hidden ? 0 : SPEED.idle;
        });

        // Resize
        window.addEventListener('resize', function () {
            var nw = toggle.getBoundingClientRect().width || 64;
            var nh = toggle.getBoundingClientRect().height || 64;
            var nextDpr = getSafePixelRatio();
            renderer.setPixelRatio(nextDpr);
            renderer.setSize(nw, nh, false);
            renderer.getDrawingBufferSize(bufferSize);
            uniforms.iResolution.value.set(bufferSize.x, bufferSize.y, 1);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

}());
