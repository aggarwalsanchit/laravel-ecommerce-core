"""Optional isolated Chromium smoke test; requires Python Playwright and Chromium.
All HTTP responses are mocked. Run: python tests/browser/panel-loader-smoke.py
Set CHROMIUM_PATH on Windows to your Chromium/Chrome executable.
"""
import asyncio, os
from pathlib import Path
from playwright.async_api import async_playwright
ROOT = Path(__file__).resolve().parents[2]
HTML = '''<!doctype html><html><head><link rel="stylesheet" href="/loader.css"></head><body>
<div id="panel-loader" class="panel-loader" hidden role="status"><div class="panel-loader-bar"></div><div class="panel-loader-box" hidden><span class="panel-loader-percent"></span></div></div><script src="/loader.js"></script>
<a id="anchor" href="#part">Anchor</a><a id="cancel" href="/slow" onclick="event.preventDefault()">Cancelled link</a>
<a id="download" href="/export" data-panel-loader="off">Download</a><a id="nav" href="/slow">Navigate</a>
<form id="cancel-form" action="/slow" onsubmit="event.preventDefault()"><button>Submit</button></form>
<form id="native-form" action="/slow"><button>Native submit</button></form><div id="part">Part</div>
</body></html>'''
async def main():
    async with async_playwright() as pw:
        browser=await pw.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
        page=await browser.new_page()
        async def mock(route):
            path=route.request.url.split('loader.test',1)[-1].split('?',1)[0]
            status=200; headers={}
            if path in ('/slow','/fail'):
                await asyncio.sleep(.8); body='<html><body>Done</body></html>'; status=500 if path=='/fail' else 200; kind='text/html'
            elif path=='/export':
                await asyncio.sleep(.35); body='data';kind='text/plain';headers={'Content-Disposition':'attachment; filename="sample.txt"'}
            elif path=='/loader.js':body=(ROOT/'public/adminpanel/assets/js/panel-loader.js').read_text();kind='text/javascript'
            elif path=='/loader.css':body=(ROOT/'public/adminpanel/assets/css/panel-loader.css').read_text();kind='text/css'
            else:body=HTML;kind='text/html'
            try:await route.fulfill(status=status,content_type=kind,headers=headers,body=body)
            except Exception:pass # aborting a mocked request may invalidate its route
        await page.route('**/*',mock)
        await page.goto('https://loader.test/');loader=page.locator('#panel-loader')
        await loader.wait_for(state='hidden');print('PASS initial load clears')
        await page.evaluate("() => { fetch('/slow'); fetch('/slow?other=1'); }");await loader.wait_for(state='visible');await loader.wait_for(state='hidden');print('PASS concurrent fetch')
        await page.evaluate("() => { const x=new XMLHttpRequest(); x.open('GET','/fail'); x.send(); }");await loader.wait_for(state='visible');await loader.wait_for(state='hidden');print('PASS failed XHR clears')
        await page.evaluate("() => { const x=new XMLHttpRequest(); x.open('GET','/slow'); x.send(); setTimeout(()=>x.abort(),300); }");await loader.wait_for(state='visible');await loader.wait_for(state='hidden');print('PASS aborted XHR clears')
        await page.evaluate("() => { fetch('/slow',{headers:{'X-Panel-Loader':'off'}}); }");await page.wait_for_timeout(300);assert await loader.is_hidden();print('PASS quiet request')
        await page.click('#anchor');await page.click('#cancel');await page.click('#cancel-form button');await page.wait_for_timeout(250);assert await loader.is_hidden();print('PASS anchor and prevented navigation')
        async with page.expect_download():await page.click('#download')
        assert await loader.is_hidden();print('PASS download exclusion')
        await page.evaluate("() => { setTimeout(()=>document.querySelector('#nav').click(),20); }");await loader.wait_for(state='visible',timeout=700);await page.wait_for_url('**/slow');print('PASS link navigation shows loader')
        await page.goto('https://loader.test/');await loader.wait_for(state='hidden');await page.evaluate("() => {setTimeout(()=>document.querySelector('#native-form button').click(),20);}");await loader.wait_for(state='visible',timeout=700);await page.wait_for_url(lambda url: '/slow' in url);print('PASS native form shows loader')
        await page.goto('https://loader.test/');await loader.wait_for(state='hidden');await page.evaluate("() => {window.PanelLoader.begin(350);}");await loader.wait_for(state='visible');await loader.wait_for(state='hidden');print('PASS fail-safe timeout')
        await browser.close()
asyncio.run(main())
