import os
import json
import google.generativeai as genai
from pydantic import BaseModel, Field, ValidationError

class Topic(BaseModel):
    topic: str
    based_on: str = Field(..., max_length=255)

class GeminiResponse(BaseModel):
    topics: list[Topic]
    summary: str

def generate_topics(prompt: str) -> dict:
    genai.configure(api_key=os.getenv("GEMINI_API_KEY"))
    
    model = genai.GenerativeModel(
        model_name="gemini-1.5-flash",
        generation_config={"response_mime_type": "application/json"}
    )
    
    response = model.generate_content(prompt)
    
    try:
        data = json.loads(response.text)
        validated = GeminiResponse(**data)
        
        topics = validated.topics[:3]
        while len(topics) < 3:
            topics.append(Topic(topic="How has everyone's day been?", based_on="General check-in default"))
            
        return {
            "topics": [{"topic": t.topic, "based_on": t.based_on} for t in topics],
            "summary": validated.summary
        }
    except (json.JSONDecodeError, ValidationError) as e:
        print(f"Validation/Parsing error: {e}. Falling back to default.")
        return {
            "topics": [
                {"topic": "What was the best part of your week?", "based_on": "Fallback standard topic"},
                {"topic": "Is there anything you'd like support with right now?", "based_on": "Fallback standard topic"},
                {"topic": "What's something you're looking forward to?", "based_on": "Fallback standard topic"}
            ],
            "summary": "The family has been experiencing a mix of emotions recently."
        }
