#!/usr/bin/env python3
"""Rough accessibility/SEO lint for server-rendered pages: python3 htmlcheck.py file.html [...]
Checks: <html lang>, <title>, meta description, exactly one <h1>, heading order, <main>, img alt, form-control labels, duplicate ids."""
import sys
from html.parser import HTMLParser

class P(HTMLParser):
    def __init__(self):
        super().__init__(); self.h=[]; self.ids=[]; self.labels_for=set(); self.controls=[]; self.problems=[]
        self.lang=False; self.title=''; self.in_title=False; self.desc=False; self.main=False; self.in_label=0; self.wrapped=0
    def handle_starttag(self,t,a):
        a=dict(a)
        if t=='html' and a.get('lang'): self.lang=True
        if t=='title': self.in_title=True
        if t=='meta' and a.get('name')=='description' and a.get('content'): self.desc=True
        if t=='main': self.main=True
        if t in ('h1','h2','h3','h4','h5','h6'): self.h.append(int(t[1]))
        if 'id' in a: self.ids.append(a['id'])
        if t=='label':
            self.in_label+=1
            if a.get('for'): self.labels_for.add(a['for'])
        if t=='img' and 'alt' not in a: self.problems.append(f"img without alt: {a.get('src','')[:50]}")
        if t in ('input','select','textarea'):
            ty=a.get('type','text')
            if ty in ('hidden','submit','button'): return
            if a.get('aria-label') or a.get('aria-labelledby'): return
            if self.in_label: return
            self.controls.append((a.get('id'),a.get('name')))
    def handle_endtag(self,t):
        if t=='title': self.in_title=False
        if t=='label' and self.in_label: self.in_label-=1
    def handle_data(self,d):
        if self.in_title: self.title+=d

def check(path):
    p=P(); p.feed(open(path,encoding='utf-8',errors='replace').read()); out=list(p.problems)
    if not p.lang: out.append('missing <html lang>')
    if not p.title.strip(): out.append('empty <title>')
    if not p.desc and 'noindex' not in open(path,encoding='utf-8',errors='replace').read(): out.append('missing meta description (indexable page)')
    if not p.main: out.append('no <main> landmark')
    if p.h.count(1)!=1: out.append(f'{p.h.count(1)} <h1> elements')
    for a,b in zip(p.h,p.h[1:]):
        if b>a+1: out.append(f'heading level jumps h{a} -> h{b}'); break
    dup=sorted({i for i in p.ids if p.ids.count(i)>1})
    if dup: out.append('duplicate ids: '+', '.join(dup[:5]))
    for i,n in p.controls:
        if not (i and i in p.labels_for): out.append(f'form control without label: id={i} name={n}')
    return out

rc=0
for f in sys.argv[1:]:
    r=check(f); print(('OK   ' if not r else 'FAIL ')+f+('' if not r else ' :: '+' | '.join(r)))
    rc|=bool(r)
sys.exit(rc)
