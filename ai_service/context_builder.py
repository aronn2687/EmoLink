def build_prompt(family_data: dict) -> str:
    moods = family_data.get("moods", [])
    journals = family_data.get("journals", [])
    summary = family_data.get("summary", "")
    
    prompt = f"You are an AI assistant designed to help families connect emotionally. You will review the recent check-ins for the '{family_data['family_name']}' family.\n\n"
    
    if summary:
        prompt += f"Previous context summary about this family:\n{summary}\n\n"
        
    prompt += "Recent Moods:\n"
    for m in moods:
        prompt += f"- {m['user_name']} was feeling {m['mood']} on {m['created_at'].strftime('%Y-%m-%d %H:%M')}\n"
        
    prompt += "\nRecent Journal Excerpts:\n"
    for j in journals:
        text = j['entry_text'][:200] + ("..." if len(j['entry_text']) > 200 else "")
        prompt += f"- {j['user_name']} wrote: \"{text}\"\n"
        
    prompt += """
Based on these inputs, suggest exactly 3 gentle, specific conversation topics this family could talk about to foster warmth and emotional connection. Keep it warm and non-judgmental. Also provide a new 'summary', which is a detailed rolling summary (2-3 sentences) capturing the nuances of their recent emotional state and any recurring themes from their journals.

You MUST respond in valid JSON matching this exact schema:
{
  "topics": [
    {"topic": "...", "based_on": "Short rationale (max 120 chars) explicitly stating why this was chosen based on the provided data"},
    {"topic": "...", "based_on": "..."},
    {"topic": "...", "based_on": "..."}
  ],
  "summary": "A detailed 2-3 sentence paragraph summarizing the family's recent emotional state, capturing specific themes and nuances."
}
"""
    return prompt
