# How well a transcription understands each film: whole narration vs the script text of tools/video/explainer.mjs.
#   python comprise.py film1.wav film2.wav ...   (16 kHz mono wav: ffmpeg -i film.mp4 -vn -ac 1 -ar 16000 film.wav)
import re, wave, difflib, numpy as np
from faster_whisper import WhisperModel
import os, sys
src = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'explainer.mjs')).read()
T = ' '.join(re.findall(r'text: "([^"]*)"', src) + re.findall(r"text: '([^']*)'", src))
norm = lambda s: re.findall(r"[a-zàâçéèêëîïôûùüœ']+", s.lower())
m = WhisperModel('small', device='cpu', compute_type='int8')
for n in sys.argv[1:]:
    w = wave.open(n); x = np.frombuffer(w.readframes(w.getnframes()), np.int16).astype(np.float32) / 32768
    segs = list(m.transcribe(x, language='fr', beam_size=1)[0]); h = ' '.join(s.text for s in segs)
    print(n, 'compris', round(difflib.SequenceMatcher(None, norm(T), norm(h)).ratio(), 3), 'confiance', round(float(np.mean([s.avg_logprob for s in segs])), 3))
