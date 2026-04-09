# Docker Workspace

VMware Ubuntu (Zorin OS) 환경에서 Docker Compose로 구성한 서비스 모음입니다.

## 구성 서비스

| 서비스 | 컨테이너명 | 접속 주소 |
|--------|-----------|----------|
| Home Assistant | homeassistant | http://localhost:8123 |
| MySQL | mysql | localhost:3307 |
| Python 센서 (sensor) | python-sensor | - |
| Python 센서 (스마트팜) | smartfarm-sensor | - |
| Grafana | grafana | http://localhost:3001 |
| n8n | n8n | http://localhost:5678 |

---

## 서비스 상세

### Home Assistant
- 이미지: `ghcr.io/home-assistant/home-assistant:stable`
- 설정 파일 경로: `./homeassistant/config`
- 네트워크: host 모드

### MySQL
- 이미지: `mysql:8.0`
- 외부 포트: `3307` (내부: 3306)
- root 비밀번호: `qwer1234`
- 데이터베이스: `jungjudb`
- 테이블:
  - `sensor` (컬럼: `id`, `temp`, `created_at`)
  - `smartfarm` (컬럼: `id`, `temperature`, `humidity`, `soil_moisture`, `light`, `soil_ph`, `created_at`)
- 데이터 저장 경로: `./mysql/data`
- 초기화 SQL: `./mysql/init/init.sql`

### Python 센서 (sensor)
- 5초마다 20.0~40.0 사이 난수(temp)를 생성하여 `jungjudb.sensor` 테이블에 저장
- MySQL 연결 실패 시 자동 재연결
- 소스: `./python-sensor/sensor.py`

### Python 센서 (스마트팜)
- 5초마다 아래 센서 데이터를 랜덤 생성하여 `jungjudb.smartfarm` 테이블에 저장
- 소스: `./smartfarm/sensor.py`

| 센서 | 범위 | 정상 범위 |
|------|------|----------|
| 온도 | 10~40°C | 15~30°C |
| 습도 | 30~95% | 50~85% |
| 토양습도 | 10~90% | 30~80% |
| 조도 | 0~100000 lux | 200~90000 lux |
| 토양 pH | 5.0~8.0 | 6.0~7.0 |

### Grafana
- 이미지: `grafana/grafana:latest`
- 외부 포트: `3001` (내부: 3000)
- 관리자 계정: `admin` / `admin`
- 데이터 저장: Docker named volume (`grafana_data`)

### n8n
- 이미지: `n8nio/n8n:latest`
- 외부 포트: `5678`
- 데이터 저장: Docker named volume (`n8n_data`)

---

## Grafana MySQL 데이터소스 설정

1. http://localhost:3001 접속 (admin / admin)
2. **Connections** → **Add new connection** → **MySQL**
3. 연결 정보 입력:
   - Host: `mysql`
   - Port: `3306`
   - Database: `jungjudb`
   - Username: `root`
   - Password: `qwer1234`
4. **Save & Test**

## Grafana 스마트팜 대시보드 쿼리

```sql
-- 온도
SELECT created_at AS time, temperature FROM smartfarm ORDER BY created_at

-- 습도
SELECT created_at AS time, humidity FROM smartfarm ORDER BY created_at

-- 토양습도
SELECT created_at AS time, soil_moisture FROM smartfarm ORDER BY created_at

-- 조도
SELECT created_at AS time, light FROM smartfarm ORDER BY created_at

-- 토양 pH
SELECT created_at AS time, soil_ph FROM smartfarm ORDER BY created_at
```

- 패널 타입: Time series
- 자동 새로고침: 5s

---

## n8n 스마트팜 알림 워크플로우

### 구성
```
Schedule Trigger (30초) → MySQL → IF (임계값 체크) → Send Email
```

### 임계값 조건 (OR)
| 센서 | 조건 |
|------|------|
| 온도 | > 30°C |
| 습도 | < 50% |
| 토양습도 | < 30% |
| 토양 pH | > 7.0 또는 < 6.0 |

### MySQL 쿼리
```sql
SELECT * FROM smartfarm ORDER BY created_at DESC LIMIT 1
```

### 이메일 설정
- SMTP: `smtp.gmail.com` / Port: `465` / SSL: ON
- 발신/수신: `jungju3756@gmail.com`
- Gmail 앱 비밀번호 사용 (2단계 인증 필요)

### 이메일 Body 템플릿
```
경고 발생!

온도: {{ $json.temperature }}°C
습도: {{ $json.humidity }}%
토양습도: {{ $json.soil_moisture }}%
조도: {{ $json.light }} lux
토양 pH: {{ $json.soil_ph }}

발생시각: {{ $json.created_at }}
```

---

## 실행 명령어

```bash
# 전체 시작
docker compose up -d

# 전체 중지
docker compose down

# 로그 확인
docker compose logs -f

# 특정 서비스 로그
docker logs python-sensor
docker logs smartfarm-sensor
docker logs grafana
docker logs mysql
docker logs n8n
```

## 폴더 구조

```
docker-ws/
├── docker-compose.yml
├── README.md
├── homeassistant/
│   └── config/
├── mysql/
│   ├── data/
│   └── init/
│       └── init.sql
├── python-sensor/
│   ├── Dockerfile
│   └── sensor.py
└── smartfarm/
    ├── Dockerfile
    └── sensor.py
```
