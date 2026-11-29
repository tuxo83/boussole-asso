# Parameter search for the voice: one model load (language model, decode steps), then every temperature x noise clamp,
# the same 4 sentences each, joined with fixed gaps into one wav per setting. TTS alone in memory.
#   LANG_MODEL=french_24l STEPS=4 TEMPS=0.2,0.3 CLAMPS=none,3 [REPS=3] VOICE=hf://... OUT=dossier python reglages.py
# The output is random: compare settings on several generations (REPS), never on one.
import io, os, wave
import numpy as np
from pocket_tts.models.tts_model import TTSModel
from pocket_tts.data.audio import stream_audio_chunks
O = os.environ.get('OUT', 'reglages'); os.makedirs(O, exist_ok=True)
T = ["Dans une association, chacun donne de son temps.", "Boussole vous rend ce temps.",
     "Monique, soixante-quatorze ans, se connecte par un lien reçu par e-mail.", "Le trésorier n'écrit plus de relances de cotisation."]
lang, steps = os.environ.get('LANG_MODEL', 'french_24l'), int(os.environ.get('STEPS', 4))
model = TTSModel.load_model(language=lang, temp=0.3, sampler_decode_steps=steps)
state = model.get_state_for_audio_prompt(os.environ['VOICE'])
class Kept(io.BytesIO):
    def close(self): pass
sr = model.config.mimi.sample_rate
for rep in range(int(os.environ.get('REPS', 1))):
  for temp in [float(t) for t in os.environ.get('TEMPS', '0.3').split(',')]:
      for clamp in os.environ.get('CLAMPS', 'none').split(','):
          model.temp = temp; model.noise_clamp = None if clamp == 'none' else float(clamp)
          parts = []
          for t in T:
              out = Kept(); stream_audio_chunks(out, model.generate_audio_stream(model_state=state, text_to_generate=t), sr)
              out.seek(0); w = wave.open(out); x = np.frombuffer(w.readframes(w.getnframes()), np.int16)
              parts += [x, np.zeros(int(0.6 * sr), np.int16)]
          tag = f'{lang}-s{steps}-t{temp}-c{clamp}' + (f'-r{rep}' if os.environ.get('REPS') else '')
          o = wave.open(f'{O}/{tag}.wav', 'wb'); o.setnchannels(1); o.setsampwidth(2); o.setframerate(sr); o.writeframes(np.concatenate(parts).tobytes()); o.close()
          print('OK', tag, flush=True)
