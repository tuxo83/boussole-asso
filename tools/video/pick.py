# For each line of explainer.mjs, the take (make.mjs --takes N) whose Whisper transcript is closest to the text,
# copied where make.mjs looks for it. Prints each score and what was heard: a low score is a line to rewrite.
# Needs faster-whisper (pip install faster-whisper). Env: WORK, VOICE (as make.mjs).
import difflib, glob, hashlib, json, os, re, shutil, subprocess, unicodedata, wave
import numpy as np
from faster_whisper import WhisperModel

WORK = os.environ.get('WORK', '/tmp/boussole-video')
VOICE = os.environ.get('VOICE', 'hf://kyutai/tts-voices/cml-tts/fr/12080_11650_000047-0001_enhanced.wav')
HERE = os.path.dirname(os.path.abspath(__file__))
lines = json.loads(subprocess.check_output(
    ['node', '-e', "import('" + HERE + "/explainer.mjs').then(m => console.log(JSON.stringify(m.lines)))"]))
model = WhisperModel('small', device='cpu', compute_type='int8')


def words(s):
    # lower case, no accents nor punctuation; numbers as Whisper writes them
    s = s.lower().replace('soixante-quatorze', '74').replace('deux ans', '2 ans')
    s = ''.join(c for c in unicodedata.normalize('NFD', s) if unicodedata.category(c) != 'Mn')
    return re.sub(r'[^a-z0-9 ]', ' ', s).split()


def heard(path):
    w = wave.open(path)
    rate = w.getframerate()
    a = np.frombuffer(w.readframes(w.getnframes()), dtype=np.int16).astype(np.float32) / 32768
    a = np.interp(np.arange(0, len(a), rate / 16000), np.arange(len(a)), a).astype(np.float32)  # Whisper wants 16 kHz
    return ' '.join(s.text.strip() for s in model.transcribe(a, language='fr', beam_size=5)[0])


for n, line in enumerate(lines):
    best = None
    tid = hashlib.sha1((VOICE + chr(10) + line['text']).encode()).hexdigest()[:12]
    for take in sorted(glob.glob(f'{WORK}/takes/{tid}-*.wav')):
        h = heard(take)
        score = difflib.SequenceMatcher(None, words(line['text']), words(h)).ratio()
        if best is None or score > best[0]:
            best = (score, take, h)
    if best is None:
        raise SystemExit(f'no take for line {n}: run make.mjs --takes 3 first')
    shutil.copy(best[1], f"{WORK}/{tid}.wav")
    print(f"{best[0]:.2f} {os.path.basename(best[1])} | {line['text']}\n     heard: {best[2]}", flush=True)
