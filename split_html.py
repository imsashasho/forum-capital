import os

with open('../forum-capital/dist/index.html', 'r', encoding='utf-8') as f:
    lines = f.readlines()

def get_block(start_marker, end_marker):
    start = -1
    end = -1
    for i, line in enumerate(lines):
        if start_marker in line:
            start = i
        if end_marker in line and start != -1:
            end = i
            break
    if start != -1 and end != -1:
        return ''.join(lines[start:end+1])
    return ''

# SVG Sprites
svg_content = get_block('<!-- START SVG SPRITE-->', '<!-- END SVG SPRITE-->')
with open('resources/views/partials/svg-sprites.blade.php', 'w', encoding='utf-8') as f:
    f.write(svg_content)

# Preloader
# Preloader has no start marker, let's find it manually `<div class="preloader"`
preloader_start = -1
preloader_end = -1
for i, line in enumerate(lines):
    if '<div class="preloader"' in line:
        preloader_start = i
    if line.strip() == '</div>' and 'preloader__bar' in lines[i-1]:
        preloader_end = i
        break
preloader_content = ''.join(lines[preloader_start:preloader_end+1])
with open('resources/views/partials/preloader.blade.php', 'w', encoding='utf-8') as f:
    f.write(preloader_content)

# Menu
menu_content = get_block('<!-- START MENU-->', '<!-- END MENU-->')
# Page BG
page_bg_content = get_block('<!-- START PAGE BACKGROUND-->', '<!-- END PAGE BACKGROUND-->')
with open('resources/views/partials/page-bg.blade.php', 'w', encoding='utf-8') as f:
    f.write(page_bg_content)

# Header
header_content = get_block('<!-- START HEADER-->', '</header>')
with open('resources/views/partials/header.blade.php', 'w', encoding='utf-8') as f:
    f.write(menu_content + '\n' + header_content)

print("Files generated successfully.")
