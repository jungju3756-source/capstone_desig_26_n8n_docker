# Docker 프로젝트 모음

Docker Compose 기반의 IoT 모니터링 및 AI 챗봇 프로젝트입니다.

---

## 프로젝트 구성

```
capstone_desig_26_n8n_docker/
├── docker-compose.yml     ← 스마트팜 모니터링 스택
├── mysql/                 ← MySQL 초기화 SQL
├── python-sensor/         ← 일반 온도 센서 시뮬레이터
├── smartfarm/             ← 스마트팜 다중 센서 시뮬레이터
└── n8n_ollama/            ← n8n + Ollama AI 챗봇 (이번 과제)
```

---

## 프로젝트 1: 스마트팜 모니터링 스택

### 개요
MySQL + Grafana + n8n + Python 센서를 Docker Compose로 구성한 스마트팜 실시간 모니터링 시스템

### 구성 서비스

| 서비스 | 포트 | 설명 |
|--------|------|------|
| Home Assistant | 8123 | 스마트홈 허브 |
| MySQL | 3307 | 센서 데이터 저장 |
| python-sensor | - | 온도 센서 시뮬레이터 (5초 주기) |
| smartfarm-sensor | - | 스마트팜 다중 센서 시뮬레이터 |
| Grafana | 3001 | 데이터 시각화 대시보드 |
| n8n | 5678 | 이상 감지 자동 알림 워크플로우 |

### 시작 방법

```bash
docker compose up -d
```

### 센서 데이터 범위

| 센서 | 측정 범위 | 정상 범위 |
|------|----------|----------|
| 온도 | 10~40°C | 15~30°C |
| 습도 | 30~95% | 50~85% |
| 토양습도 | 10~90% | 30~80% |
| 조도 | 0~100,000 lux | 200~90,000 lux |
| 토양 pH | 5.0~8.0 | 6.0~7.0 |

### n8n 알림 워크플로우

```
Schedule Trigger (30초) → MySQL 조회 → IF 임계값 체크 → Gmail 발송
```

임계값 조건 (OR):
- 온도 > 30°C
- 습도 < 50%
- 토양습도 < 30%
- 토양 pH > 7.0 또는 < 6.0

### Grafana 대시보드 설정

1. `http://localhost:3001` 접속 (admin / admin)
2. Connections → MySQL 데이터소스 추가
   - Host: `mysql`, Port: `3306`, Database: `jungjudb`
3. 대시보드 패널 쿼리:

```sql
SELECT created_at AS time, temperature FROM smartfarm ORDER BY created_at
SELECT created_at AS time, humidity FROM smartfarm ORDER BY created_at
SELECT created_at AS time, soil_moisture FROM smartfarm ORDER BY created_at
```

---

## 프로젝트 2: n8n + Ollama AI 챗봇

> 📁 `n8n_ollama/` 폴더 참고

### 개요
n8n workflow + Ollama 로컬 LLM을 Docker로 연동한 AI 챗봇 구현  
Chat Trigger → HTTP Request(Ollama API) → 응답 추출 구조

### 구성

| 서비스 | 포트 | 설명 |
|--------|------|------|
| n8n | 3000 | Workflow 자동화 및 챗봇 UI |
| Ollama | 11434 | 로컬 LLM 서버 |

### 사용 모델

| 모델 | 크기 | 특징 |
|------|------|------|
| llama3.2:latest | 2.0 GB | 고성능 |
| llama3.2:1b | 1.3 GB | 빠른 응답 (경량) |

### 시작 방법

```bash
cd n8n_ollama
docker compose up -d

# 모델 다운로드
docker exec ollama ollama pull llama3.2
docker exec ollama ollama pull llama3.2:1b
```

### n8n Workflow 구성

```
[Chat Trigger] → [HTTP Request → Ollama] → [Code → 응답 추출]
```

**HTTP Request 노드 설정:**
- URL: `http://ollama:11434/api/chat`
- Method: POST / Body Type: JSON

```json
{
  "model": "llama3.2:1b",
  "messages": [{ "role": "user", "content": "={{ $json.chatInput }}" }],
  "stream": false
}
```

**Code 노드 (응답 추출):**
```javascript
const answer = $input.first().json.message.content;
return [{ json: { output: answer } }];
```

### 주요 트러블슈팅

| 오류 | 원인 | 해결 |
|------|------|------|
| Docker 명령어 없음 | Docker Desktop WSL Integration 비활성화 | Docker Desktop 설정에서 WSL distro 토글 ON |
| 포트 5678 충돌 | Windows 다른 프로세스가 점유 | n8n 포트를 3000으로 변경 |
| Chat Trigger 응답 실패 | WEBHOOK_URL 미설정 | 환경변수에 `WEBHOOK_URL=http://localhost:3000` 추가 |
| Ollama body 오류 | Send Body 미설정 | HTTP Request 노드에서 Send Body ON, ContentType JSON 설정 |
| Native Ollama 노드 오류 | Credential 없이 Publish 불가 | HTTP Request 노드로 Ollama API 직접 호출로 대체 |

> 상세 내용: `n8n_ollama/README.md` 참고

---

## 전체 실행 명령어

```bash
# 스마트팜 스택
docker compose up -d
docker compose down

# n8n + Ollama 챗봇
cd n8n_ollama && docker compose up -d
cd n8n_ollama && docker compose down

# 로그 확인
docker compose logs -f
docker logs n8n
docker logs ollama
```
