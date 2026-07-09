import os
from fastapi import FastAPI
from pydantic import BaseModel
import uvicorn

import db
import context_builder
import gemini_client

app = FastAPI()

class GenerateRequest(BaseModel):
    family_id: int

@app.post("/generate-topics")
def generate_topics_endpoint(req: GenerateRequest):
    # Note: Service assumes a trusted caller (PHP) verifying membership on localhost.
    
    family_data = db.get_family_data(req.family_id)
    if not family_data:
        return {"status": "error", "message": "Family not found."}
        
    if not family_data["moods"] and not family_data["journals"]:
        return {"status": "empty", "message": "Not enough check-ins yet."}
        
    prompt = context_builder.build_prompt(family_data)
    
    print(f"--- Prompt sent to Gemini for family_id {req.family_id} ---\n{prompt}\n---------------------")
    
    try:
        ai_result = gemini_client.generate_topics(prompt)
        
        db.save_ai_results(req.family_id, ai_result["topics"], ai_result["summary"])
        
        return {
            "status": "ok",
            "topics": [t["topic"] for t in ai_result["topics"]]
        }
    except Exception as e:
        return {"status": "error", "message": str(e)}

if __name__ == "__main__":
    uvicorn.run("main:app", host="127.0.0.1", port=int(os.getenv("AI_PORT", 8001)), reload=True)
