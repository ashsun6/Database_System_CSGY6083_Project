# Pinterest-like Social Media Web Site 

This project is a **Pinterest-style web application** built as part of NYU Tandon’s Database Systems course.  
It demonstrates **full-stack development with PHP and PostgreSQL**, focusing on relational database design, normalization, and web integration.

## Features

- **User Management**: Registration, login, session tracking with secure password hashing.  
- **Boards & Pinning**: Create boards, upload images or add via URL, tag pictures, and organize content.  
- **Repins**: Repost existing content while preserving attribution to the original picture.  
- **Social Features**: Friend requests, likes, and comments with privacy settings (e.g. restrict comments to friends).  
- **Follow Streams**: Aggregate multiple boards into personalized content feeds.  
- **Search**: Query by tags, users, or board titles.  
- **Robust Deletion Logic**: Cascading deletes for users, boards, repins, and comments while preserving referential integrity.  

## Tech Stack

- **Backend**: PHP (running on a local PHP server)  
- **Database**: PostgreSQL (with normalized relational schema and foreign key constraints)  
- **Frontend**: HTML/CSS (basic UI for interaction with PHP endpoints)  

## Database Design

- Designed a fully normalized **ER model** with strong entity/relationship representation.  
- Implemented relational schema with primary keys, foreign keys, cascades, and unique constraints.  
- Included time attributes (timestamps) for nearly all relationships to support feeds, timelines, and data mining tasks.  

**Key Entities:**  
- `User` – stores user credentials, profile info, and comment permissions.  
- `Board` – collections of user-curated pins.  
- `Picture` – uploaded or linked images stored with blob support.  
- `Repin` – reposts of pictures associated with boards.  
- `FollowStream` – collections of boards followed by a user.  
- `Comment`, `Like`, `Tag` – social interactions and metadata.  

![ER Diagram](./ER_Diagram.png)

## Relational Schema

**Users**  
`Users(uid, uemail, uname, register_time, comment_permission)`  
- `uemail` must be unique  

**Picture**  
`Picture(pid, uid, url, time, image_blob)`  
- `uid` is a foreign key → `Users`  

**Repin**  
`Repin(rid, pid, uid, bid, time)`  
- `pid` is a foreign key → `Picture`  
- `uid` is a foreign key → `Users`  
- `bid` is a foreign key → `Board`  

**Board**  
`Board(bid, uid, btitle)`  
- `uid` is a foreign key → `Users`  

**FollowStream**  
`FollowStream(fid, uid, ftitle)`  
- `uid` is a foreign key → `Users`  

**Follow**  
`Follow(fid, bid, time)`  
- `fid` is a foreign key → `FollowStream`  
- `bid` is a foreign key → `Board`  

**Friend**  
`Friend(uid_from, uid_to, time_request, time_accept, accepted)`  
- `uid_from` is a foreign key → `Users`  
- `uid_to` is a foreign key → `Users`  

**Comment**  
`Comment(cid, uid, rid, time, content)`  
- `uid` is a foreign key → `Users`  
- `rid` is a foreign key → `Repin`  

**Like**  
`Like(uid, pid, time)`  
- `uid` is a foreign key → `Users`  
- `pid` is a foreign key → `Picture`  

**Tag**  
`Tag(tid, content)`  
- `content` must be unique  

**HasTag**  
`HasTag(pid, tid)`  
- `pid` is a foreign key → `Picture`  
- `tid` is a foreign key → `Tag`  


## Example Schema (PostgreSQL)

```sql
CREATE TABLE users (
  uid SERIAL PRIMARY KEY,
  uemail VARCHAR(64) UNIQUE NOT NULL,
  uname VARCHAR(64) NOT NULL,
  comment_permission BOOLEAN DEFAULT FALSE NOT NULL,
  register_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE TABLE picture (
  pid SERIAL PRIMARY KEY,
  uid INTEGER NOT NULL REFERENCES users(uid) ON DELETE CASCADE,
  url TEXT NOT NULL,
  image_blob BYTEA,
  time TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE TABLE board (
  bid SERIAL PRIMARY KEY,
  uid INTEGER NOT NULL REFERENCES users(uid) ON DELETE CASCADE,
  btitle VARCHAR(64) NOT NULL
);

```

## Website Pages

- **Login / Register**: Secure auth with PHP sessions.  
- **Home**: Displays follow streams and aggregated posts.  
- **Profile**: Shows user’s boards, friends, and pending requests.  
- **Create Pages**: Create new boards, streams, or upload images.  
- **Pinboard Page**: View and interact with board content.  
- **Repin Page**: Repin posts, like, and comment (with permission checks).  
- **Search Page**: Find content by tags or users.  

## Setup Instructions

1. Install **PostgreSQL**, configure username and password, and create the schema accordingly.  
2. Install and run a **local PHP server** (e.g. `php -S localhost:8000`).  
3. Update username and password in Php.  
4. Visit [http://localhost:8000](http://localhost:8000) to visit the website.  

## Project Structure

```
/project-root
│── /images              # Uploaded image files
│── *.php                 # PHP scripts (auth, CRUD, repin, search, etc.)
│── index.php            # Login page
│── README.md            # Project documentation
```

## Highlights

- Emphasizes **database integrity** via cascades and constraints.  
- Demonstrates **secure session handling** in PHP.  
- Implements **scalable social features** (likes, comments, follows).  
- Bridges **theory (ER model, schema design)** with **practice (live app)**.  