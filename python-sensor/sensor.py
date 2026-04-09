import time
import random
import mysql.connector
from mysql.connector import Error

def connect():
    while True:
        try:
            conn = mysql.connector.connect(
                host="mysql",
                user="root",
                password="qwer1234",
                database="jungjudb"
            )
            print("MySQL 연결 성공")
            return conn
        except Error as e:
            print(f"연결 실패, 5초 후 재시도: {e}")
            time.sleep(5)

def main():
    conn = connect()
    cursor = conn.cursor()

    while True:
        try:
            temp = round(random.uniform(20.0, 40.0), 2)
            cursor.execute("INSERT INTO sensor (temp) VALUES (%s)", (temp,))
            conn.commit()
            print(f"저장됨: temp={temp}")
        except Error as e:
            print(f"오류 발생, 재연결 시도: {e}")
            conn = connect()
            cursor = conn.cursor()
        time.sleep(5)

if __name__ == "__main__":
    main()
