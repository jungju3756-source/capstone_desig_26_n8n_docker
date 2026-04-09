import time
import random
import mysql.connector
from mysql.connector import Error

# 임계값 설정
THRESHOLDS = {
    "temperature": (15, 30),     # 정상 범위
    "humidity": (50, 85),
    "soil_moisture": (30, 80),
    "light": (200, 90000),
    "soil_ph": (6.0, 7.0),
}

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

def generate_data():
    return {
        "temperature":   round(random.uniform(10.0, 40.0), 1),
        "humidity":      round(random.uniform(30.0, 95.0), 1),
        "soil_moisture": round(random.uniform(10.0, 90.0), 1),
        "light":         random.randint(0, 100000),
        "soil_ph":       round(random.uniform(5.0, 8.0), 2),
    }

def check_alert(data):
    alerts = []
    for key, (low, high) in THRESHOLDS.items():
        val = data[key]
        if val < low:
            alerts.append(f"{key}={val} (낮음, 기준:{low}~{high})")
        elif val > high:
            alerts.append(f"{key}={val} (높음, 기준:{low}~{high})")
    return alerts

def main():
    conn = connect()
    cursor = conn.cursor()

    while True:
        try:
            data = generate_data()
            cursor.execute("""
                INSERT INTO smartfarm (temperature, humidity, soil_moisture, light, soil_ph)
                VALUES (%s, %s, %s, %s, %s)
            """, (
                data["temperature"],
                data["humidity"],
                data["soil_moisture"],
                data["light"],
                data["soil_ph"],
            ))
            conn.commit()

            alerts = check_alert(data)
            status = "경고: " + ", ".join(alerts) if alerts else "정상"
            print(f"저장됨: {data} | {status}")

        except Error as e:
            print(f"오류 발생, 재연결 시도: {e}")
            conn = connect()
            cursor = conn.cursor()

        time.sleep(5)

if __name__ == "__main__":
    main()
