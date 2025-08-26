# HRFlow - HR Management System (GitHub Demo)

🚀 **Live Demo**: [View Demo](https://yourusername.github.io/hr-management)

This is the GitHub Pages compatible demo version of the HR Management System, designed for portfolio presentation and easy hosting.

## Demo Features

### 🎯 **Instant Access**
- No login required - visitors go directly to the dashboard
- Professional job listings with search and filtering
- Company statistics and overview
- Responsive design for all devices

### 💼 **Job Portal Functionality**
- Browse 12+ sample job postings across various departments
- Search by keywords, filter by department, location, and job type
- Detailed job descriptions with salary ranges
- Professional UI with smooth animations

### 🔐 **Full System Access**
- Click "Login for Full Access" to access the complete HR system
- Admin and candidate dashboards with full functionality
- All original features preserved and working

## Quick Start

### For GitHub Pages Hosting:

1. **Fork this repository**
2. **Switch to the `github-demo` branch**
3. **Enable GitHub Pages** in repository settings
4. **Set source to `github-demo` branch**
5. **Your demo is live!**

### For Local Development:

```bash
# Clone and switch to demo branch
git clone https://github.com/yourusername/hr-management.git
cd hr-management
git checkout github-demo

# If you have PHP/MySQL setup:
# - Import database.sql
# - Update database config in src/php/config_public.php
# - Access via localhost

# For static hosting (GitHub Pages):
# - No setup needed, uses sample data automatically
```

## Architecture

### Smart Fallback System
- **Database Available**: Shows live job postings and data
- **Database Unavailable**: Automatically uses realistic sample data
- **GitHub Pages**: Works perfectly with static hosting

### Entry Flow
```
Visitor → index.html → Auto-redirect → public_dashboard.php
                                    ↓
                               Professional Demo
                                    ↓
                            "Login" → Full System Access
```

## Demo vs Full System

| Feature | Demo Version | Full System |
|---------|-------------|-------------|
| Job Browsing | ✅ Full Access | ✅ Full Access |
| Job Applications | Login Required | ✅ Full Access |
| Admin Dashboard | Login Required | ✅ Full Access |
| User Management | Login Required | ✅ Full Access |
| Database | Sample Data Fallback | Full Database |

## Technologies Demonstrated

- **Frontend**: HTML5, CSS3, JavaScript, Responsive Design
- **Backend**: PHP, MySQL with fallback handling
- **Features**: Search/Filter, AJAX, Animations, Mobile-first
- **Hosting**: GitHub Pages compatible, Professional deployment

## Portfolio Highlights

✨ **Professional Design** - Modern, clean interface with smooth animations  
🔍 **Advanced Search** - Real-time filtering and search functionality  
📱 **Responsive** - Perfect on desktop, tablet, and mobile  
⚡ **Performance** - Fast loading with optimized assets  
🛡️ **Robust** - Graceful fallbacks and error handling  
🎨 **UX/UI** - Intuitive navigation and user experience  

## Contact

**Developer**: [Your Name]  
**Email**: your.email@example.com  
**LinkedIn**: [Your LinkedIn Profile]  
**Portfolio**: [Your Portfolio Website]  

---

⭐ **Star this repository** if you found it helpful!  
🔗 **Connect with me** for collaboration opportunities!