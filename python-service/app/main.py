from pathlib import Path
import csv
import math
import joblib
import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field
from typing import List, Dict, Any

ROOT = Path(__file__).resolve().parents[1]
DATA_DIR = ROOT / "data"
MODEL_PATH = ROOT / "models" / "posture_rf.joblib"
CSV_PATH = DATA_DIR / "posture_samples.csv"
DATA_DIR.mkdir(exist_ok=True)
MODEL_PATH.parent.mkdir(exist_ok=True)

FEATURES = [
    "head_forward_ratio",
    "trunk_lean_deg",
    "shoulder_tilt_deg",
    "shoulder_visibility",
    "hip_visibility",
]

app = FastAPI(title="HealthMotion AI API", version="0.1.0")
model = None

def load_model():
    global model
    if MODEL_PATH.exists():
        try:
            model = joblib.load(MODEL_PATH)
        except Exception:
            model = None

load_model()

class Landmark(BaseModel):
    x: float
    y: float
    z: float = 0.0
    visibility: float = 1.0

class PredictRequest(BaseModel):
    landmarks: List[Landmark]

class DatasetRequest(BaseModel):
    features: Dict[str, float]
    label: str = Field(pattern="^(netral|kepala_maju|badan_membungkuk|miring_lateral)$")

def angle_from_vertical(dx: float, dy: float) -> float:
    return abs(math.degrees(math.atan2(dx, max(abs(dy), 1e-6))))

def extract_features(points: List[Landmark]) -> Dict[str, float]:
    if len(points) < 25:
        raise HTTPException(status_code=422, detail="Diperlukan minimal 25 landmark pose.")
    # MediaPipe Pose indices: nose=0, left/right shoulder=11/12, left/right hip=23/24
    nose, ls, rs, lh, rh = points[0], points[11], points[12], points[23], points[24]
    shoulder_x = (ls.x + rs.x) / 2
    shoulder_y = (ls.y + rs.y) / 2
    hip_x = (lh.x + rh.x) / 2
    hip_y = (lh.y + rh.y) / 2

    torso_len = math.sqrt((shoulder_x - hip_x) ** 2 + (shoulder_y - hip_y) ** 2)
    torso_len = max(torso_len, 1e-5)
    head_forward = abs(nose.x - shoulder_x) / torso_len
    trunk_lean = angle_from_vertical(shoulder_x - hip_x, hip_y - shoulder_y)
    shoulder_tilt = abs(math.degrees(math.atan2(rs.y - ls.y, max(abs(rs.x - ls.x), 1e-6))))
    shoulder_vis = min(ls.visibility, rs.visibility)
    hip_vis = min(lh.visibility, rh.visibility)

    return {
        "head_forward_ratio": float(head_forward),
        "trunk_lean_deg": float(trunk_lean),
        "shoulder_tilt_deg": float(shoulder_tilt),
        "shoulder_visibility": float(shoulder_vis),
        "hip_visibility": float(hip_vis),
    }

def baseline_classify(f: Dict[str, float]):
    if min(f["shoulder_visibility"], f["hip_visibility"]) < 0.35:
        return "pose_tidak_valid", 0.0, "Pastikan kepala, bahu, dan pinggul terlihat."
    # Thresholds are initial engineering heuristics, not clinical cut-offs.
    if f["shoulder_tilt_deg"] > 12:
        return "miring_lateral", 0.60, "Bahu tampak tidak sejajar pada estimasi kamera."
    if f["head_forward_ratio"] > 0.42:
        return "kepala_maju", 0.60, "Kepala terdeteksi relatif maju terhadap bahu."
    if f["trunk_lean_deg"] > 18:
        return "badan_membungkuk", 0.60, "Kemiringan batang tubuh melewati ambang prototipe."
    return "netral", 0.60, "Postur relatif netral menurut ambang prototipe."

@app.get("/health")
def health():
    return {"status": "ok", "model_loaded": model is not None}

@app.post("/predict")
def predict(req: PredictRequest):
    features = extract_features(req.landmarks)
    if model is not None:
        x = np.array([[features[k] for k in FEATURES]], dtype=float)
        label = str(model.predict(x)[0])
        confidence = float(max(model.predict_proba(x)[0])) if hasattr(model, "predict_proba") else 0.0
        method = "random_forest"
        message = "Klasifikasi menggunakan model Random Forest hasil pelatihan dataset."
    else:
        label, confidence, message = baseline_classify(features)
        method = "baseline_rules"
    return {
        "label": label,
        "confidence": round(confidence, 4),
        "method": method,
        "message": message,
        "features": features,
    }

@app.post("/dataset")
def save_dataset(req: DatasetRequest):
    missing = [k for k in FEATURES if k not in req.features]
    if missing:
        raise HTTPException(status_code=422, detail=f"Fitur belum lengkap: {missing}")
    exists = CSV_PATH.exists()
    with CSV_PATH.open("a", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=FEATURES + ["label"])
        if not exists:
            writer.writeheader()
        row = {k: float(req.features[k]) for k in FEATURES}
        row["label"] = req.label
        writer.writerow(row)
    return {"saved": True, "file": "data/posture_samples.csv"}
