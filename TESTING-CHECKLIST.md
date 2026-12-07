# ✅ Testing Checklist — Work Portal

## 🔐 Authentication
- [ ] Login with valid credentials
- [ ] Login with invalid password → shows error
- [ ] OTP received on email
- [ ] OTP verification works
- [ ] Wrong OTP rejected
- [ ] Expired OTP rejected
- [ ] Remember Me works
- [ ] Session timeout after 2 hours
- [ ] Logout clears session
- [ ] Rate limiting after 5 attempts

## 📊 Dashboard
- [ ] All 8 KPI cards display numbers
- [ ] 4 charts render correctly
- [ ] Top performers list shows
- [ ] Recent tasks show
- [ ] Empty state shows when no data

## ✅ Tasks
- [ ] Create task with all fields
- [ ] Subtasks created
- [ ] Assignee notified
- [ ] Edit task works
- [ ] Delete task (soft delete)
- [ ] Kanban drag & drop updates status
- [ ] Time tracking start/stop
- [ ] File upload (multiple)
- [ ] File download
- [ ] Comments with @mentions
- [ ] Filters work
- [ ] Pagination works
- [ ] Search works

## 👥 Employees
- [ ] Add employee with avatar
- [ ] Edit employee
- [ ] Delete employee (soft)
- [ ] Search & filter works
- [ ] Pagination works
- [ ] Profile view shows stats

## 🏢 Departments
- [ ] Add department
- [ ] Edit department
- [ ] Delete department
- [ ] Department head assigns
- [ ] Card stats accurate

## 💬 Chat
- [ ] Create direct chat
- [ ] Send message
- [ ] Receive message in real-time
- [ ] File upload
- [ ] Typing indicator
- [ ] Unread badge shows
- [ ] Auto-scroll to latest

## 📢 Announcements
- [ ] Create announcement
- [ ] Target all/department
- [ ] Pin to top
- [ ] View increments
- [ ] Notifications sent

## 📚 Knowledge Base
- [ ] Add article
- [ ] Search works
- [ ] Category filter
- [ ] View count increments

## 🕐 Attendance
- [ ] Check-in works
- [ ] Live timer runs
- [ ] Check-out works
- [ ] Late detection
- [ ] Calendar shows correctly
- [ ] CSV export works
- [ ] Monthly report

## 🏖️ Leave
- [ ] Request leave
- [ ] Balance check
- [ ] Manager approval
- [ ] Rejection with reason
- [ ] Cancel request
- [ ] Balance updates
- [ ] Notifications sent

## 📁 Projects
- [ ] Create project
- [ ] Add members
- [ ] Link tasks
- [ ] Progress calculation
- [ ] Edit project
- [ ] Delete project

## ⚙️ Settings
- [ ] Save general settings
- [ ] Save email settings
- [ ] Save theme settings
- [ ] Reload shows saved values

## 🌙 Dark Mode
- [ ] Toggle works
- [ ] Preference saved
- [ ] All pages respect

## 📱 Responsive
- [ ] Mobile layout (375px)
- [ ] Tablet layout (768px)
- [ ] Desktop (1920px)
- [ ] Sidebar toggle on mobile

## 🔒 Security
- [ ] CSRF token required on POST
- [ ] SQL injection prevented
- [ ] XSS escaped
- [ ] File upload validation
- [ ] Rate limiting works
- [ ] Audit logs created

## 🚀 Performance
- [ ] Page load < 2s
- [ ] Charts render < 1s
- [ ] Large lists paginate
- [ ] No console errors
- [ ] No PHP warnings

---

**Test Date:** _____________  
**Tested By:** _____________  
**Status:** Pass / Fail