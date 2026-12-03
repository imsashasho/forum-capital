import os

with open('../forum-capital/dist/index.html', 'r', encoding='utf-8') as f:
    lines = f.readlines()

def get_block_by_marker(start_marker, end_marker):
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

# Footer
footer_content = get_block_by_marker('<!-- START FOOTER-->', '<!-- END FOOTER-->')
with open('resources/views/partials/footer.blade.php', 'w', encoding='utf-8') as f:
    f.write(footer_content)

# Modals & Up-button
# From <a class="up-btn" to the end of body
up_btn_start = -1
for i, line in enumerate(lines):
    if '<a class="up-btn"' in line:
        up_btn_start = i
        break
        
modals_content = ''.join(lines[up_btn_start:-3]) # exclude </body> </html>
with open('resources/views/partials/modals.blade.php', 'w', encoding='utf-8') as f:
    f.write(modals_content)

print("Second batch generated")
