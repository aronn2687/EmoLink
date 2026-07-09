import os
import pymysql
from dotenv import load_dotenv

load_dotenv()

def get_connection():
    return pymysql.connect(
        host=os.getenv('DB_HOST', '127.0.0.1'),
        user=os.getenv('DB_USER', 'root'),
        password=os.getenv('DB_PASS', ''),
        database=os.getenv('DB_NAME', 'emolink'),
        cursorclass=pymysql.cursors.DictCursor
    )

def get_family_data(family_id: int):
    """
    Fetches the last ~10 moods, last ~7 journals, and current summary
    strictly for the given family_id.
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            # Check if family exists
            cursor.execute("SELECT id, family_name FROM families WHERE id = %s", (family_id,))
            family = cursor.fetchone()
            if not family:
                return None

            # Get recent moods
            cursor.execute("""
                SELECT u.name as user_name, m.mood, m.created_at, fm.visibility
                FROM moods m
                JOIN users u ON m.user_id = u.id
                JOIN family_members fm ON m.user_id = fm.user_id AND m.family_id = fm.family_id
                WHERE m.family_id = %s
                ORDER BY m.created_at DESC
                LIMIT 10
            """, (family_id,))
            moods = cursor.fetchall()
            
            # Anonymize private moods
            for m in moods:
                if m['visibility'] == 'private':
                    m['user_name'] = 'An Anonymous Family Member'

            # Get recent journals
            cursor.execute("""
                SELECT u.name as user_name, j.entry_text, j.created_at, fm.visibility
                FROM journal_entries j
                JOIN users u ON j.user_id = u.id
                JOIN family_members fm ON j.user_id = fm.user_id AND j.family_id = fm.family_id
                WHERE j.family_id = %s
                ORDER BY j.created_at DESC
                LIMIT 7
            """, (family_id,))
            journals = cursor.fetchall()
            
            # Anonymize private journals
            for j in journals:
                if j['visibility'] == 'private':
                    j['user_name'] = 'An Anonymous Family Member'

            # Get current ai context summary
            cursor.execute("SELECT summary FROM ai_context WHERE family_id = %s", (family_id,))
            context = cursor.fetchone()
            summary = context['summary'] if context and context['summary'] else ""

            return {
                "family_name": family["family_name"],
                "moods": moods,
                "journals": journals,
                "summary": summary
            }
    finally:
        conn.close()

def save_ai_results(family_id: int, topics: list, new_summary: str):
    """
    Saves the generated topics and updates the family's rolling summary.
    Executes as a single transaction to prevent orphaned topics/summaries.
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            # Insert topics
            for t in topics:
                topic_text = t.get('topic', '')
                based_on = t.get('based_on', '')[:255] # cap at 255 per schema
                cursor.execute("""
                    INSERT INTO ai_topics (family_id, topic_text, based_on)
                    VALUES (%s, %s, %s)
                """, (family_id, topic_text, based_on))
            
            # Upsert summary
            cursor.execute("""
                INSERT INTO ai_context (family_id, summary)
                VALUES (%s, %s)
                ON DUPLICATE KEY UPDATE summary = VALUES(summary)
            """, (family_id, new_summary))
            
        conn.commit()
    except Exception as e:
        conn.rollback()
        raise e
    finally:
        conn.close()
