# HostelHub

HostelHub is a localized, mobile-first social timeline and management application designed specifically for college hostel residents. It provides a centralized hub for students to connect, share updates, and stay informed about what's happening in their hostel.

## 🚀 Current Features (v1.0)

*   **Social Feed**: A mobile-first Instagram-style feed where residents can post photos and captions.
*   **User Authentication**: Secure login and registration using bcrypt password hashing.
*   **AI Content Moderation**: Automatically screens image captions using the Google Gemini 1.5 Flash API to detect toxicity or inappropriate content before it hits the public feed.
*   **Image Uploads**: Secure image uploading with strict MIME type validation and file size limits.

## 🚧 Upcoming Features (Planned)

We are currently planning a massive feature expansion that will include:
1.  **Mess Menu & Ratings**: View the daily food menu and rate meals.
2.  **Official Notice Board**: A dedicated space for wardens and admins to pin important announcements.
3.  **Complaints & Maintenance Tracker**: Easily log issues (e.g., plumbing, electrical) and track their resolution status.
4.  **Lost & Found Hub**: Report lost items or post found items to quickly reconnect them with their owners.
5.  **Social Engagement**: Upvote ("Like") and comment on posts in the timeline.
6.  **Events Organizer**: Plan, browse, and RSVP to hostel events like study groups or movie nights.

## 🛠️ Tech Stack

*   **Frontend**: React.js (Vite), Tailwind CSS, React Router v6, Axios
*   **Backend**: PHP 8.x (REST API), PDO
*   **Database**: MySQL 8.x
*   **AI Integration**: Google Gemini REST API

## 💻 Local Setup Instructions

### Prerequisites
*   A local web server (XAMPP, WAMP, or PHP Built-in Server)
*   MySQL Server
*   Node.js (for the frontend)
*   A Google Gemini API Key

### Backend Setup
1.  Create a MySQL database (e.g., `hostelhub`).
2.  Import the `database.sql` file into your MySQL instance.
3.  Navigate to `/backend/config/` and open `.env`. Fill in your database credentials and `GEMINI_API_KEY`.
4.  Serve the backend using your local server environment (e.g., `php -S localhost:8000` from the `/backend` folder).

### Frontend Setup
1.  Navigate to the `/frontend` directory: `cd frontend`
2.  Install dependencies: `npm install`
3.  Start the development server: `npm run dev`
4.  Open the provided localhost URL in your browser!
