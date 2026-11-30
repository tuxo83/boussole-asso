# Single-channel dereverberation (WPE) of a wav: python wpe.py in.wav out.wav [taps] [delay] [iterations]
import sys, wave, numpy as np
from nara_wpe.wpe import wpe
from nara_wpe.utils import stft, istft
src, dst = sys.argv[1], sys.argv[2]
taps, delay, it = (int(x) for x in (sys.argv[3:6] + ['10', '3', '5'][len(sys.argv[3:6]):]))
w = wave.open(src); sr = w.getframerate(); x = np.frombuffer(w.readframes(w.getnframes()), np.int16).astype(np.float64) / 32768
Y = stft(x[None, :], size=512, shift=128).transpose(2, 0, 1)          # (freq, channel, time)
Z = wpe(Y, taps=taps, delay=delay, iterations=it, statistics_mode='full').transpose(1, 2, 0)
z = istft(Z, size=512, shift=128)[0][:len(x)]
z = z / max(1e-9, np.abs(z).max()) * np.abs(x).max()
o = wave.open(dst, 'wb'); o.setnchannels(1); o.setsampwidth(2); o.setframerate(sr); o.writeframes((np.clip(z, -1, 1) * 32767).astype(np.int16).tobytes()); o.close()
