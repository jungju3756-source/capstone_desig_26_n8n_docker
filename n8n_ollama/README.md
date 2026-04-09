# n8n + Ollama Local Chatbot

n8n과 Ollama를 Docker로 연동한 로컬 LLM 챗봇 구현입니다.  
Chat Trigger → HTTP Request (Ollama) → 응답 추출 구조로 동작합니다.

---

## 구성

| 서비스 | 포트 | 설명 |
|--------|------|------|
| ollama | 11434 | 로컬 LLM 서버 |
| n8n | 3000 | workflow 자동화 (컨테이너 내부 5678 → 호스트 3000) |

---

## 사용 모델

| 모델 | 크기 | 설명 |
|------|------|------|
| llama3.2:latest | 2.0 GB | 기본 모델 (고성능) |
| llama3.2:1b | 1.3 GB | 경량 모델 (빠른 응답) |

---

## 시작 방법

### 1. 컨테이너 기동

```bash
docker compose up -d
```

### 2. Ollama 모델 pull

```bash
docker exec ollama ollama pull llama3.2
docker exec ollama ollama pull llama3.2:1b
```

### 3. n8n 접속

브라우저에서 `http://localhost:3000` 접속 후 계정 생성

### 4. Workflow 구성

n8n 웹UI에서 아래 노드 3개를 순서대로 연결:

```
[Chat Trigger] → [HTTP Request → Ollama] → [Code → 응답 추출]
```

**HTTP Request 노드 설정:**
- URL: `http://ollama:11434/api/chat`
- Method: `POST`
- Body Content Type: `JSON`
- Body:
```json
{
  "model": "llama3.2:1b",
  "messages": [
    { "role": "user", "content": "={{ $json.chatInput }}" }
  ],
  "stream": false
}
```

**Code 노드 (응답 추출):**
```javascript
const answer = $input.first().json.message.content;
return [{ json: { output: answer } }];
```

### 5. Workflow Publish

우측 상단 **Publish** 버튼 클릭 후 채팅 테스트

---

## 컨테이너 종료

```bash
docker compose down
```

---

## 트러블슈팅 (발생한 오류 및 해결)

### 오류 1: Docker 명령어를 찾을 수 없음

**증상**
```
The command 'docker' could not be found in this WSL 2 distro.
```

**원인**  
WSL2에서 Docker Desktop의 WSL Integration이 활성화되지 않음

**해결**  
Docker Desktop → Settings → Resources → WSL Integration → 현재 distro 토글 ON 후 WSL 터미널 재시작

---

### 오류 2: n8n 포트 바인딩 실패 (5678 포트 충돌)

**증상**  
`docker compose ps` 에서 n8n 포트가 `5678/tcp`만 표시되고 `0.0.0.0:5678->5678/tcp` 로 바인딩되지 않음  
Windows 브라우저에서 `localhost:5678` 접속 불가

**원인**  
Windows의 다른 프로세스(Docker Desktop 내부 서비스)가 이미 5678 포트를 점유  
`netstat -ano | findstr :5678` 결과에서 Docker 컨테이너가 없어도 PID 4(System)가 LISTENING 상태 확인됨

**해결**  
docker-compose.yaml에서 n8n 포트를 3000으로 변경
```yaml
ports:
  - "3000:5678"
```

---

### 오류 3: Chat Trigger "Error: Failed to receive response"

**증상**  
n8n 채팅창에서 메시지를 보내면 `Error: Failed to receive response` 반복 출력  
Executions 탭에 실행 기록이 남지 않음

**원인**  
`WEBHOOK_URL` 환경변수가 설정되지 않아 Chat Trigger가 컨테이너 내부 주소(localhost:5678)로 webhook을 등록함  
브라우저는 해당 주소에 접근할 수 없어 응답 수신 실패

**해결**  
docker-compose.yaml의 n8n 환경변수에 추가:
```yaml
environment:
  - WEBHOOK_URL=http://localhost:3000
  - N8N_EDITOR_BASE_URL=http://localhost:3000
```
컨테이너 재시작 후 정상 동작 확인

---

### 오류 4: Ollama HTTP Request "missing request body"

**증상**  
```
Bad request - please check your parameters
missing request body
```

**원인**  
HTTP Request 노드의 Body 설정에서 `Send Body` 토글이 OFF 상태이거나  
Body 형식이 올바르게 지정되지 않음

**해결**  
HTTP Request 노드에서:
- `Send Body` → ON
- `Body Content Type` → `JSON`
- Body에 올바른 JSON 입력 (표현식은 `={{ }}` 형식 사용)

---

### 오류 5: Ollama Native 노드 Credential 오류

**증상**  
AI Agent + Ollama Chat Model 노드 조합 사용 시  
`Node does not have any credentials set` 오류로 Workflow Publish 불가

**원인**  
n8n의 native Ollama Chat Model 노드는 반드시 Credential(Base URL 포함)을 등록해야 동작함  
Credential 없이는 Publish 자체가 차단됨

**해결**  
native Ollama 노드 대신 **HTTP Request 노드**로 Ollama API를 직접 호출하는 방식으로 변경  
HTTP Request는 Credential 없이 URL만으로 동작 가능
