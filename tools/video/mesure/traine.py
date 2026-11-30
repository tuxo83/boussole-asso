# Reverb tail estimate: mean level 40-200 ms after each speech offset, relative to the speech level (dB, lower = drier)
import sys, subprocess, numpy as np
for f in sys.argv[1:]:
    raw = subprocess.run(['ffmpeg','-v','error','-i',f,'-f','s16le','-ac','1','-ar','16000','-'],capture_output=True).stdout
    x = np.frombuffer(raw, np.int16).astype(float)/32768; h=160
    e = np.array([np.sqrt((x[i:i+h]**2).mean()+1e-12) for i in range(0,len(x)-h,h)]); db = 20*np.log10(e)
    sp = db > db.max()-30; ref = np.median(db[sp]); tails=[]
    for i in range(1,len(sp)-25):
        if sp[i-1] and not sp[i] and not sp[i:i+20].any(): tails.append(db[i+4:i+20].mean()-ref)
    print(f'{f:28s} queue {np.mean(tails):6.1f} dB  ({len(tails)} fins)')
