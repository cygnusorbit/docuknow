#!/usr/bin/env python3
"""Minimal POT extractor for a WordPress plugin: PHP and JS gettext calls with a given text domain,
translator comments, plural and context forms, plus block.json title/description."""
import os, re, sys, json, datetime
root, domain, out, name, version = sys.argv[1:6]
SKIP = {'.patch-backups', 'node_modules', 'tests', 'bin', 'dev-reference', 'vendor', '.git', 'Claude outputs', '.wordpress-org', 'scripts'}
FUN = {'__':('s',), '_e':('s',), 'esc_html__':('s',), 'esc_html_e':('s',), 'esc_attr__':('s',), 'esc_attr_e':('s',),
       '_x':('s','c'), '_ex':('s','c'), 'esc_html_x':('s','c'), 'esc_attr_x':('s','c'), '_n':('s','p',None), '_nx':('s','p',None,'c'),
       '_n_noop':('s','p'), '_nx_noop':('s','p','c')}
STR = r"""'(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*\""""
call = re.compile(r'(?<![\w>$:])(' + '|'.join(sorted(map(re.escape, FUN), key=len, reverse=True)) + r')\s*\(')
def unq(t):
    q = t[0]; b = t[1:-1]
    if q == "'":
        return b.replace("\\'", "'").replace('\\\\', '\\')
    return bytes(b, 'utf-8').decode('unicode_escape').encode('latin-1').decode('utf-8') if '\\' in b else b
def args(src, i):
    out = []; depth = 0; cur = ''; j = i
    while j < len(src):
        ch = src[j]
        if ch in '\'"':
            m = re.match(STR, src[j:], re.S)
            if not m: return None, j
            cur += m.group(0); j += len(m.group(0)); continue
        if ch in '([{': depth += 1
        elif ch in ')]}':
            if depth == 0:
                out.append(cur.strip()); return out, j
            depth -= 1
        elif ch == ',' and depth == 0:
            out.append(cur.strip()); cur = ''; j += 1; continue
        cur += ch; j += 1
    return None, j
entries = {}
def add(msg, ctx, plural, ref, comment):
    k = (ctx, msg)
    e = entries.setdefault(k, {'refs': [], 'plural': plural, 'comments': []})
    e['refs'].append(ref)
    if comment and comment not in e['comments']: e['comments'].append(comment)
for d, dirs, files in os.walk(root):
    dirs[:] = sorted(x for x in dirs if x not in SKIP and not x.startswith('.'))
    for f in sorted(files):
        p = os.path.join(d, f); rel = os.path.relpath(p, root)
        if f == 'block.json':
            j = json.load(open(p))
            for key in ('title', 'description'):
                if j.get(key): add(j[key], 'block ' + key, None, rel, '')
            continue
        if not (f.endswith('.php') or f.endswith('.js')) or f.endswith('.min.js'): continue
        src = open(p, encoding='utf-8', errors='replace').read()
        for m in call.finditer(src):
            fn = m.group(1); a, end = args(src, m.end())
            if not a: continue
            spec = FUN[fn]
            if len(a) <= len(spec): continue
            dom = a[len(spec)]
            if not re.fullmatch(STR, dom, re.S) or unq(dom) != domain: continue
            vals = {}
            ok = True
            for k, v in zip(spec, a):
                if k is None: continue
                if not re.fullmatch(STR, v, re.S): ok = False; break
                vals[k] = unq(v)
            if not ok: continue
            line = src.count('\n', 0, m.start()) + 1
            before = src[max(0, m.start() - 400):m.start()]
            cm = re.findall(r'/\*\s*(translators:.*?)\*/|//\s*(translators:[^\n]*)', before, re.S | re.I)
            comment = ''
            if cm:
                last = cm[-1]; comment = (last[0] or last[1]).strip()
                # only if the comment is close (within 3 lines)
                tail = before[before.rfind(comment):]
                if tail.count('\n') > 3: comment = ''
            add(vals['s'], vals.get('c'), vals.get('p'), '%s:%d' % (rel, line), comment)
def esc(s): return s.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n').replace('\t', '\\t')
now = datetime.datetime.utcnow().strftime('%Y-%m-%dT%H:%M:%S+00:00')
o = ['# Copyright (C) %s %s' % (datetime.date.today().year, name), '# This file is distributed under the GPLv2 or later.', 'msgid ""', 'msgstr ""',
 '"Project-Id-Version: %s %s\\n"' % (name, version), '"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/%s\\n"' % domain,
 '"MIME-Version: 1.0\\n"', '"Content-Type: text/plain; charset=UTF-8\\n"', '"Content-Transfer-Encoding: 8bit\\n"',
 '"POT-Creation-Date: %s\\n"' % now, '"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n"', '"Last-Translator: FULL NAME <EMAIL@ADDRESS>\\n"',
 '"Language-Team: LANGUAGE <LL@li.org>\\n"', '"X-Domain: %s\\n"' % domain, '']
for (ctx, msg), e in entries.items():
    for c in e['comments']: o.append('#. ' + c.replace('\n', ' '))
    for i in range(0, len(e['refs']), 4): o.append('#: ' + ' '.join(e['refs'][i:i+4]))
    if ctx: o.append('msgctxt "%s"' % esc(ctx))
    o.append('msgid "%s"' % esc(msg))
    if e['plural']:
        o += ['msgid_plural "%s"' % esc(e['plural']), 'msgstr[0] ""', 'msgstr[1] ""']
    else:
        o.append('msgstr ""')
    o.append('')
open(out, 'w', encoding='utf-8').write('\n'.join(o))
print(len(entries), 'strings ->', out)
