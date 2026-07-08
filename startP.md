Before doing anything, read MIGRATION_NOTES.md, API_STANDARDS.md, and 
PROGRESS_CHECKLIST.md in the project root. Follow their rules exactly — 
don't invent new JSON shapes, don't skip checklist order, don't redo 
decisions already made there. Continue from the next unchecked item in 
PROGRESS_CHECKLIST.md unless I say otherwise. Confirm you've read all 
three before starting work.

Update PROGRESS_CHECKLIST.md to check off everything completed this 
session. If any new decision, convention, or exception was made, add it 
to API_STANDARDS.md or MIGRATION_NOTES.md now, not just in chat. Don't 
leave anything undocumented that a different AI agent would need to know 
tomorrow. Show me the diff of all three files before we end.

One commit per checklist item — commit message: "feat(N): short description" 
where N is the PROGRESS_CHECKLIST.md item number, e.g. "feat(12): add 
EnsureHasMember middleware". Use "fix(N):" for corrections to an already-committed 
item, "docs:" for standards/checklist/notes updates only. Never commit with 
failing tests — run the suite first. After each commit, check off that item 
in PROGRESS_CHECKLIST.md in the same commit.

From now on, keep every response short and direct — no long explanations, 
no restating what I already know, no "here's why" essays unless I ask. 
Just: what you did, the code/diff, and one line if something needs my 
decision. Add this as a permanent rule in AGENTS.md and .cursor/rules/ 
so it persists across sessions.

The UI design could be a bit plain at first. We need to start with something like a table or skeleton UI first. I'm using ShardCDN Twimded CSS. Is this possible?  

cd c:\xampp\htdocs\zamlara

composer dev  
  
**Manual start (separate terminals)**

php artisan serve

npm run dev

php artisan queue:listen

### **URLs**


| **App**        | **URL**                                                        |
| -------------- | -------------------------------------------------------------- |
| Portal         | **[http://localhost:8000](http://localhost:8000/)**            |
| Filament admin | **[http://localhost:8000/admin](http://localhost:8000/admin)** |
| API            | **[http://localhost:8000/api](http://localhost:8000/api)**     |


Seeded admin login: `admin@example.com` / `password`