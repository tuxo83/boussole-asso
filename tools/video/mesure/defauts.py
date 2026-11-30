# Audio defects in wav files: clipping, clicks (sudden jumps), and whether clicks fall on a regular grid (codec frames)
import sys, wave, numpy as np
for f in sys.argv[1:]:
    w = wave.open(f); sr = w.getframerate(); x = np.frombuffer(w.readframes(w.getnframes()), np.int16).astype(float) / 32768
    peak = np.abs(x).max(); clip = int((np.abs(x) > 0.99).sum())
    d = np.diff(x); r = np.abs(d - np.convolve(d, np.ones(9) / 9, 'same'))          # jump vs its neighbourhood
    thr = 8 * np.median(r[r > 0]) if (r > 0).any() else 1
    idx = np.where(r > max(thr, 0.08))[0]
    clicks = idx[np.insert(np.diff(idx) > sr // 200, 0, True)] if len(idx) else idx
    grid = ''
    if len(clicks) > 4:
        ph = (clicks / sr * 12.5) % 1                                                 # Mimi frames: 12.5 per second
        hist = np.histogram(ph, bins=10, range=(0, 1))[0]; grid = f' | phase 80 ms max {hist.max()}/{len(clicks)}'
    print(f'{f.split("/")[-1]:28s} {sr} Hz crête {peak:.2f} écrêtés {clip:4d} clics {len(clicks):4d} ({len(clicks)/(len(x)/sr):.1f}/s){grid}')
