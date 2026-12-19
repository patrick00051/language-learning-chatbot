# Auth & Profile diagrams (Mermaid source)

These diagrams cover this module only. Copy each Mermaid block into a Mermaid-compatible editor or use it as a reference for draw.io. The rubric does not specify the diagram types; confirm the required notation with the instructor. Use-case representation below is a flowchart, not a formal UML use-case drawing.

## 1. Use case overview

```mermaid
flowchart LR
    Guest[Guest]
    Member[Authenticated Student or Tutor]
    Admin[Authenticated Admin]
    subgraph LinguaFlow
        Home([View Home])
        Signup([Create Account])
        Login([Log In])
        Read([View Own Profile])
        Update([Update Own Profile])
        Delete([Delete Own Account])
        Logout([Log Out])
    end
    Guest --> Home
    Guest --> Signup
    Guest --> Login
    Member --> Read
    Member --> Update
    Member --> Delete
    Member --> Logout
    Admin --> Read
    Admin --> Update
    Admin --> Logout
```

## 2. Class diagram

```mermaid
classDiagram
    class Database {
        -PDO connection$
        +connection() PDO$
    }
    class User {
        -PDO pdo
        +create(name, email, hash, role) int
        +findByEmail(email) array
        +findById(id) array
        +updateProfile(id, name, language, goal) void
        +delete(id) bool
        +publicData(row) array$
    }
    class AuthController {
        -User users
        +signup(data)
        +login(data)
        +logout()
    }
    class ProfileController {
        -User users
        -currentUser() array
        +show()
        +update(data)
        +delete(data)
    }
    class ValidationMiddleware {
        +signup(data) array$
        +login(data) array$
        +profile(data) array$
        +enforce(errors) void$
    }
    AuthController --> User
    ProfileController --> User
    User ..> Database
    AuthController ..> ValidationMiddleware
    ProfileController ..> ValidationMiddleware
```

## 3. Sequence diagram — signup

```mermaid
sequenceDiagram
    actor Student
    participant UI as Signup.html / auth.js
    participant Router as public/index.php
    participant Auth as AuthController
    participant V as ValidationMiddleware
    participant U as User Model
    participant DB as MySQL
    Student->>UI: Enter account details
    UI->>Router: POST auth/signup (JSON)
    Router->>Auth: signup(data)
    Auth->>V: Validate input
    alt Invalid input
        V-->>UI: HTTP 422
    else Valid input
        Auth->>U: findByEmail(email)
        U->>DB: SELECT by email
        DB-->>U: Existing row or none
        U-->>Auth: Existing row or none
        alt Email exists
            Auth-->>UI: HTTP 409
        else New email
            Auth->>Auth: password_hash()
            Auth->>U: create(name, email, hash, role)
            U->>DB: INSERT
            DB-->>U: New ID
            U-->>Auth: ID
            Auth->>U: findById(id)
            U->>DB: SELECT by ID
            DB-->>U: New row
            U-->>Auth: User row
            Auth->>Auth: Create session and regenerate ID
            Auth-->>UI: HTTP 201 + safe user data
            UI-->>Student: Redirect to Profile.html
        end
    end
```

## 4. Data design (single-table ER view)

```mermaid
erDiagram
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        varchar preferred_language
        varchar learning_goal
        timestamp created_at
        timestamp updated_at
    }
```

Relationships to Progress, QuizResult, Conversation and other team modules must be based on the actual agreed database schema; they are not verified from the provided ZIP.
