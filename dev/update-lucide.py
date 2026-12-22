#!/usr/bin/env python3
"""Writes icons/lucide/*.svg and etc/icon-tags/lucide.json from the npm package lucide-static.

    python3 -I dev/update-lucide.py 0.563.0 1.95.0

Needs only Python. The first version gives the icons; newer ones renamed and removed icons that content may use. The second one is
optional: a newer version with more tags for the icons that still exist in it.
"""
import base64
import hashlib
import io
import json
import pathlib
import re
import sys
import tarfile
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
REGISTRY = 'https://registry.npmjs.org/lucide-static/'


def download(url):
    with urllib.request.urlopen(url, timeout=60) as response:
        return response.read()


def minify(svg):
    """Without the comment, the class and the white space: the renderer sets the class."""
    svg = re.sub(r'<!--.*?-->', '', svg, flags=re.S)
    svg = re.sub(r'\s+', ' ', svg).strip()
    svg = re.sub(r'(<svg[^>]*?) class="[^"]*"', r'\1', svg, count=1)
    return re.sub(r'> <', '><', svg).replace(' />', '/>').replace(' >', '>').replace('< ', '<')


def fetch(version):
    """The package, checked against the digest of the registry"""
    dist = json.loads(download(REGISTRY + version))['dist']
    data = download(dist['tarball'])
    algorithm, digest = dist['integrity'].split('-', 1)
    if base64.b64encode(hashlib.new(algorithm, data).digest()).decode() != digest:
        sys.exit('The download does not have the digest of the registry.')

    return tarfile.open(fileobj=io.BytesIO(data))


def main(version, tag_version=None):
    icons, tags = {}, {}
    with fetch(version) as package:
        for member in package.getmembers():
            icon = re.fullmatch(r'package/icons/([a-z0-9-]+)\.svg', member.name)
            if icon and member.isfile():
                icons[icon[1]] = minify(package.extractfile(member).read().decode())
            elif member.name == 'package/tags.json':
                tags = json.load(package.extractfile(member))
            elif member.name == 'package/LICENSE':
                licence = package.extractfile(member).read()

    if tag_version:
        with fetch(tag_version) as package:
            for name, words in json.load(package.extractfile('package/tags.json')).items():
                tags[name] = tags.get(name, []) + words

    # an old name of an icon has no tags of its own, but the same drawing
    same = {}
    for name, svg in icons.items():
        same.setdefault(svg, []).append(name)
    words = {}
    for names in same.values():
        found = sorted({tag for name in names for tag in tags.get(name, []) if not tag.startswith('$')})
        words.update({name: found for name in names if found})

    folder = ROOT / 'icons' / 'lucide'
    folder.mkdir(parents=True, exist_ok=True)
    for old in folder.glob('*.svg'):
        old.unlink()
    for name, svg in icons.items():
        (folder / (name + '.svg')).write_text(svg + '\n', encoding='utf-8')
    (folder / 'LICENSE').write_bytes(licence)
    lines = [json.dumps(name) + ': ' + json.dumps(words[name], ensure_ascii=False) for name in sorted(words)]
    (ROOT / 'etc' / 'icon-tags' / 'lucide.json').write_text('{\n' + ',\n'.join(lines) + '\n}\n', encoding='utf-8')
    print(f'lucide-static {version}: {len(icons)} icons, {len(words)} with tags')


if __name__ == '__main__':
    main(*sys.argv[1:3]) if len(sys.argv) > 1 else sys.exit(__doc__)
