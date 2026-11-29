# THE VOICE SERVER of make.mjs: Pocket TTS with the settings chosen by ear (more lively than `pocket-tts serve`,
# which cannot change them): 5 decode steps, temperature 0.6. Same API as `pocket-tts serve` (POST /tts, form text
# and voice_url), so make.mjs does not change. Run it alone (about 2.1 GB of RAM), in the Pocket TTS environment; cloning a voice
# from a recording needs Kyutai's model with voice cloning: accept its terms on huggingface.co/kyutai/pocket-tts, then HF_TOKEN=...
#     python tools/video/voix.py            # serves on 127.0.0.1:8765 (POCKET_URL of make.mjs)
import io, os
import uvicorn
from fastapi import FastAPI, Form
from fastapi.responses import Response
from pocket_tts.data.audio import stream_audio_chunks
from pocket_tts.models.tts_model import TTSModel

STEPS = int(os.environ.get('STEPS', 5))
TEMP = float(os.environ.get('TEMP', 0.6))
model = TTSModel.load_model(language=os.environ.get('LANGUAGE_MODEL', 'french_24l'), temp=TEMP, sampler_decode_steps=STEPS)
voices = {}


class Kept(io.BytesIO):
    def close(self):  # stream_audio_chunks closes its file: keep the bytes readable
        pass

app = FastAPI()


@app.get('/')
def ready():
    return {'steps': STEPS, 'temperature': TEMP}


@app.post('/tts')
def tts(text: str = Form(...), voice_url: str = Form('estelle')):
    if voice_url not in voices:
        voices[voice_url] = model.get_state_for_audio_prompt(voice_url)
    out = Kept()
    stream_audio_chunks(out, model.generate_audio_stream(model_state=voices[voice_url], text_to_generate=text),
                        model.config.mimi.sample_rate)
    return Response(out.getvalue(), media_type='audio/wav')


if __name__ == '__main__':
    uvicorn.run(app, host='127.0.0.1', port=8765, log_level='warning')
