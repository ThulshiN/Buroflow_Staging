# save this file as `get_oauth_token.py`
# import sys
# import requests
# import json

# url = "https://accounts.zoho.com.au/oauth/v2/token"

# client_id = sys.argv[1]
# client_secret = sys.argv[2]
# refresh_token = sys.argv[3]

# payload = f'refresh_token={refresh_token}&client_id={client_id}&client_secret={client_secret}&grant_type=refresh_token'
# headers = {
#   'Content-Type': 'application/x-www-form-urlencoded'
# }

# response = requests.post(url, headers=headers, data=payload)
# print(response.text)


import sys
import requests
import mysql.connector
from datetime import datetime, timedelta

def save_to_database(data, refresh_token,db_password,db_username,db_name):
    try:
        conn = mysql.connector.connect(
            host='127.0.0.1',
            user=db_username,
            password=db_password,
            database=db_name
        )
        cursor = conn.cursor()
        if 'access_token' in data:
            expires_at = datetime.now() + timedelta(seconds=int(data['expires_in']))
            cursor.execute("""
                INSERT INTO zoho_oauth (access_token, refresh_token, expires_at, token_type, api_domain)
                VALUES (%s, %s, %s, %s, %s)
            """, (data['access_token'], refresh_token, expires_at, data['token_type'], data['api_domain']))
            conn.commit()
            print('Token saved successfully.')
        else:
            print('Failed to fetch token.')
    except mysql.connector.Error as err:
        print(f"Error: {err}")
    finally:
        if conn.is_connected():
            cursor.close()
            conn.close()

def main(client_id, client_secret, refresh_token, db_password,db_username,db_name):
    url = "https://accounts.zoho.com.au/oauth/v2/token"
    payload = f'refresh_token={refresh_token}&client_id={client_id}&client_secret={client_secret}&grant_type=refresh_token'
    headers = {'Content-Type': 'application/x-www-form-urlencoded'}

    response = requests.post(url, headers=headers, data=payload)
    data = response.json()
    save_to_database(data, refresh_token,db_password,db_username,db_name)

if __name__ == "__main__":
    if len(sys.argv) == 7:
        main(sys.argv[1], sys.argv[2], sys.argv[3],sys.argv[4],sys.argv[5],sys.argv[6])
    else:
        print("Invalid arguments. Expected usage: python script.py CLIENT_ID CLIENT_SECRET REFRESH_TOKEN")
