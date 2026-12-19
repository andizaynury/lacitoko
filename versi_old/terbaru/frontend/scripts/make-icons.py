"""Membuat ikon PWA LaciToko (laci toko bergaya sederhana). Jalankan: python3 scripts/make-icons.py"""
from PIL import Image, ImageDraw

GREEN, DARK, WHITE = (5, 150, 105), (4, 120, 87), (255, 255, 255)

def draw(size: int, maskable: bool) -> Image.Image:
    img = Image.new("RGBA", (size, size), GREEN if maskable else (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    if not maskable:
        d.rounded_rectangle([0, 0, size - 1, size - 1], radius=int(size * 0.22), fill=GREEN)
    pad = size * (0.30 if maskable else 0.22)          # area aman untuk ikon maskable
    x0, y0, x1, y1 = pad, pad * 1.05, size - pad, size - pad * 1.05
    h = y1 - y0
    d.rounded_rectangle([x0, y0, x1, y0 + h * 0.46], radius=size * 0.04, fill=WHITE)            # laci atas
    d.rounded_rectangle([x0, y0 + h * 0.54, x1, y1], radius=size * 0.04, fill=WHITE)            # laci bawah
    cx, hw, hh = (x0 + x1) / 2, (x1 - x0) * 0.16, h * 0.06
    for top in (y0 + h * 0.19, y0 + h * 0.73):                                                  # gagang laci
        d.rounded_rectangle([cx - hw, top, cx + hw, top + hh], radius=hh / 2, fill=DARK)
    return img

for name, size, maskable in [("icon-192", 192, False), ("icon-512", 512, False), ("icon-maskable-512", 512, True), ("apple-touch-icon", 180, True)]:
    draw(size, maskable).save(f"public/icons/{name}.png")
open("public/icons/favicon.svg", "w").write(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#059669"/>'
    '<rect x="14" y="14" width="36" height="16" rx="3" fill="#fff"/><rect x="14" y="34" width="36" height="16" rx="3" fill="#fff"/>'
    '<rect x="26" y="20" width="12" height="4" rx="2" fill="#047857"/><rect x="26" y="40" width="12" height="4" rx="2" fill="#047857"/></svg>')
print("ikon dibuat")
