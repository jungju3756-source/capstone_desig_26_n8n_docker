# 스마트 냉장고 레시피 추천 시스템
**중간고사 프로젝트 — Docker + n8n + Ollama + LAMP + YouTube API**

---

## 프로젝트 개요

냉장고 사진을 업로드하면 AI(Ollama)가 재료를 자동 인식하고, 가능한 요리를 추천한 뒤 YouTube 레시피 영상 링크까지 제공하는 통합 시스템. PHP 웹 대시보드로 재료 목록과 유통기한을 관리하며, 재료 추가 시 n8n 워크플로가 자동으로 레시피를 재분석한다.

---

## 시스템 아키텍처

```
사용자 브라우저
      │
      ▼
┌─────────────────────────────────────────────────┐
│              LAMP (Apache + PHP)                 │
│   - 냉장고 사진 업로드 UI                          │
│   - 재료 / 유통기한 대시보드                        │
│   - 레시피 결과 표시                               │
└─────────────┬───────────────────────────────────┘
              │ REST API / Webhook
              ▼
┌─────────────────────────────────────────────────┐
│                   n8n                            │
│   Workflow 1: 사진 업로드 → Ollama 분석           │
│   Workflow 2: 재료 추가 → 레시피 자동 재탐색       │
│   Workflow 3: 유통기한 임박 알림                   │
└────────────┬────────────────┬───────────────────┘
             │                │
             ▼                ▼
    ┌─────────────┐   ┌──────────────────┐
    │   Ollama    │   │  YouTube Data    │
    │ (llava 모델)│   │     API v3       │
    │ 이미지 분석  │   │  레시피 영상 검색  │
    └─────────────┘   └──────────────────┘
             │
             ▼
    ┌─────────────────┐
    │    MariaDB      │
    │  - ingredients  │
    │  - recipes      │
    │  - recipe_videos│
    └─────────────────┘
```

---

## 기술 스택

| 구성요소 | 역할 | 버전 |
|---------|------|------|
| Docker / Docker Compose | 전체 서비스 컨테이너화 | latest |
| Apache + PHP | 웹 프론트엔드 & API 서버 | PHP 8.2 |
| MariaDB | 재료·레시피·유통기한 저장 | 10.11 |
| n8n | 자동화 워크플로 엔진 | latest |
| Ollama (llava) | 냉장고 이미지 분석 (Vision LLM) | llava:13b |
| YouTube Data API v3 | 레시피 동영상 검색 | v3 |

---

## 디렉토리 구조

```
mid_exam/
├── docker-compose.yml
├── .env                        # API 키, DB 비밀번호 등 환경변수
├── README.md
│
├── php/                        # Apache + PHP 컨테이너
│   ├── Dockerfile
│   ├── apache.conf
│   └── src/
│       ├── index.php           # 메인 대시보드
│       ├── upload.php          # 냉장고 사진 업로드
│       ├── ingredients.php     # 재료 목록 / 유통기한 관리
│       ├── recipes.php         # 추천 레시피 + 영상 링크
│       ├── api/
│       │   ├── add_ingredient.php    # 재료 추가 API
│       │   ├── get_ingredients.php   # 재료 조회 API
│       │   └── trigger_analysis.php  # n8n 웹훅 트리거
│       └── assets/
│           ├── css/style.css
│           └── js/app.js
│
├── db/
│   └── init.sql                # DB 스키마 초기화
│
├── n8n/
│   └── workflows/
│       ├── 01_image_analysis.json   # 이미지 분석 워크플로
│       ├── 02_ingredient_added.json # 재료 추가 자동 분석
│       └── 03_expiry_alert.json     # 유통기한 알림
│
└── uploads/                    # 업로드된 냉장고 사진 저장소
```

---

## 데이터베이스 스키마

```sql
-- 재료 테이블
CREATE TABLE ingredients (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,        -- 재료명
    quantity    VARCHAR(50),                  -- 수량/단위
    expiry_date DATE,                         -- 유통기한
    category    VARCHAR(50),                  -- 채소/육류/유제품 등
    added_by    ENUM('image','manual') DEFAULT 'manual',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 레시피 테이블
CREATE TABLE recipes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,       -- 요리명
    ingredients  JSON,                        -- 필요 재료 목록
    description  TEXT,                        -- 요리 설명
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 레시피-영상 연결 테이블
CREATE TABLE recipe_videos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id   INT,
    youtube_url VARCHAR(300),                 -- YouTube 링크
    title       VARCHAR(300),                 -- 영상 제목
    thumbnail   VARCHAR(300),                 -- 썸네일 URL
    channel     VARCHAR(200),                 -- 채널명
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id)
);

-- 분석 이력 테이블
CREATE TABLE analysis_history (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    image_path      VARCHAR(500),
    detected_items  JSON,                     -- Ollama 인식 결과 원문
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## n8n 워크플로 상세

### Workflow 1 — 냉장고 이미지 분석
```
[Webhook: POST /analyze-image]
    │
    ▼
[PHP가 base64 이미지 전송]
    │
    ▼
[Ollama Node: llava 모델]
  Prompt: "이 냉장고 사진에서 보이는 식재료를 JSON 배열로 나열해줘.
           형식: [{name, quantity, category}]"
    │
    ▼
[Function Node: JSON 파싱 및 정제]
    │
    ▼
[MariaDB Node: ingredients 테이블 INSERT]
    │
    ▼
[Workflow 2 트리거: 레시피 검색]
    │
    ▼
[Webhook Response: 재료 목록 반환]
```

### Workflow 2 — 레시피 자동 추천 + YouTube 검색
```
[Webhook or Workflow1 호출]
    │
    ▼
[MariaDB Node: 현재 재료 전체 조회]
    │
    ▼
[Ollama Node: llama3 모델]
  Prompt: "재료: {ingredients_list}
           이 재료들로 만들 수 있는 한국 요리 3가지를 추천하고
           각 요리에 필요한 재료와 간단한 설명을 JSON으로 반환해줘."
    │
    ▼
[Function Node: 레시피 파싱]
    │
    ▼
[Loop: 각 레시피마다]
    │
    ├─[MariaDB: recipes INSERT]
    │
    └─[HTTP Node: YouTube Data API v3]
        검색어: "{recipe_name} 레시피 만들기"
        결과: 상위 2개 영상 URL + 썸네일
            │
            ▼
        [MariaDB: recipe_videos INSERT]
    │
    ▼
[Webhook Response: 레시피 + 영상 목록 반환]
```

### Workflow 3 — 유통기한 임박 알림
```
[Schedule Trigger: 매일 오전 9시]
    │
    ▼
[MariaDB Node: expiry_date <= NOW() + 3일 조회]
    │
    ▼
[IF Node: 임박 재료 있음?]
    │
    ├─ Yes → [n8n 내장 알림 or 이메일 발송]
    │          + [Workflow 2 재트리거: 임박 재료 우선 레시피 추천]
    │
    └─ No  → [종료]
```

---

## Docker Compose 구성

```yaml
# docker-compose.yml 핵심 서비스

services:
  php:           # Apache + PHP 8.2
    build: ./php
    ports: ["80:80"]
    volumes: ["./php/src:/var/www/html", "./uploads:/var/www/html/uploads"]
    depends_on: [mariadb]

  mariadb:       # MariaDB 10.11
    image: mariadb:10.11
    volumes: ["./db/init.sql:/docker-entrypoint-initdb.d/init.sql"]
    environment:
      MYSQL_DATABASE: fridge_db
      MYSQL_USER: fridge_user
      MYSQL_PASSWORD: ${DB_PASSWORD}

  n8n:           # n8n 자동화
    image: n8nio/n8n
    ports: ["5678:5678"]
    environment:
      N8N_BASIC_AUTH_USER: ${N8N_USER}
      N8N_BASIC_AUTH_PASSWORD: ${N8N_PASSWORD}

  ollama:        # Ollama LLM 서버
    image: ollama/ollama
    ports: ["11434:11434"]
    volumes: ["ollama_data:/root/.ollama"]
    # GPU 사용 시: runtime: nvidia
```

---

## 주요 기능 흐름

### 기능 1 — 냉장고 사진으로 재료 자동 인식

1. 사용자가 `upload.php`에서 냉장고 사진 업로드
2. PHP가 이미지를 base64 인코딩 후 n8n 웹훅으로 전송
3. n8n → Ollama(llava) 이미지 분석 → 재료 JSON 추출
4. MariaDB `ingredients` 테이블 자동 저장
5. 즉시 레시피 추천 워크플로 실행

### 기능 2 — 재료 수동 추가 시 자동 레시피 재탐색

1. 사용자가 대시보드에서 재료 직접 입력 (이름, 수량, 유통기한)
2. `add_ingredient.php` → DB 저장 + n8n 웹훅 트리거
3. n8n이 전체 재료 재분석 → 새 레시피 + YouTube 영상 갱신
4. 화면 자동 새로고침

### 기능 3 — 재료 & 유통기한 모니터링 대시보드

- 재료 목록 테이블 (이름/수량/유통기한/카테고리)
- 유통기한 상태 색상 표시
  - 빨강: 만료됨
  - 주황: 3일 이내
  - 초록: 여유 있음
- 재료별 CRUD (추가/수정/삭제)

### 기능 4 — 레시피 + YouTube 영상 추천

- 현재 보유 재료 기반 요리 3가지 추천
- 각 요리별 YouTube 레시피 영상 2개 링크 + 썸네일 표시
- 재료 변경 시 자동 갱신

---

## 환경 변수 (.env)

```env
DB_PASSWORD=your_db_password
DB_ROOT_PASSWORD=your_root_password
N8N_USER=admin
N8N_PASSWORD=your_n8n_password
YOUTUBE_API_KEY=your_youtube_data_api_v3_key
OLLAMA_BASE_URL=http://ollama:11434
```

---

## 설치 및 실행

```bash
# 1. 저장소 클론 및 이동
git clone <repo>
cd mid_exam

# 2. 환경변수 설정
cp .env.example .env
# .env 파일에 API 키 입력

# 3. 컨테이너 실행
docker compose up -d

# 4. Ollama 모델 다운로드 (최초 1회)
docker exec -it mid_exam-ollama-1 ollama pull llava
docker exec -it mid_exam-ollama-1 ollama pull llama3

# 5. n8n 워크플로 임포트
# http://localhost:5678 접속 → 워크플로 JSON 임포트

# 6. 웹 접속
# http://localhost
```

---

## 개발 일정

| 주차 | 작업 |
|------|------|
| 1주차 | Docker Compose 환경 구성, DB 스키마 설계 |
| 2주차 | Ollama 이미지 분석 테스트, n8n 워크플로 1·2 구현 |
| 3주차 | PHP 대시보드 개발 (업로드, 재료 관리, 레시피 표시) |
| 4주차 | YouTube API 연동, 유통기한 알림 워크플로, 통합 테스트 |

---

## 참고 API

- **Ollama API**: `POST http://ollama:11434/api/generate` (이미지 분석)
- **YouTube Data API v3**: `GET https://www.googleapis.com/youtube/v3/search`
- **n8n Webhook**: `POST http://n8n:5678/webhook/{id}`
