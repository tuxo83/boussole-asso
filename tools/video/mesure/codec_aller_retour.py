# A human recording through the model's audio codec (Mimi) and back, with no speech synthesis:
# if the round trip already sounds metallic, the codec is the cause, not the settings.
import sys, subprocess, numpy as np, torch, scipy.io.wavfile
from pocket_tts.models.tts_model import TTSModel
from pocket_tts.modules.stateful_module import init_states
m = TTSModel.load_model(language='french')
sr = m.config.mimi.sample_rate
for src, dst in zip(sys.argv[1::2], sys.argv[2::2]):
    raw = subprocess.run(['ffmpeg', '-v', 'error', '-i', src, '-f', 's16le', '-ac', '1', '-ar', str(sr), '-'], capture_output=True).stdout
    x = torch.from_numpy(np.frombuffer(raw, np.int16).astype(np.float32) / 32768)[None, None, :]
    with torch.no_grad():
        lat = m.mimi.encode_to_latent(x)
        y = m.mimi.decode_from_latent(lat, init_states(m.mimi, batch_size=1, sequence_length=10000))
    y = y.squeeze().numpy(); scipy.io.wavfile.write(dst, sr, (np.clip(y, -1, 1) * 32767).astype(np.int16)); print('OK', dst, sr)
