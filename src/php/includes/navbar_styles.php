<?php
// Ensure this file is included, not accessed directly
if (!defined('INCLUDED')) {
    header("HTTP/1.0 403 Forbidden");
    exit;
}
?>
<style>
@import url('https://fonts.googleapis.com/css?family=Manrope:700|Manrope:400');

:root {
  --text: hsl(0, 0%, 99%);
  --textDim: hsl(0, 0%, 60%);
  --background: hsl(0, 0%, 7%);
  --primary: hsl(155, 100%, 65%);
  --primaryBg: hsla(155, 100%, 65%, 1%);
  --primaryHi: hsla(155, 100%, 75%, 25%);
  --primaryFg: hsl(155, 100%, 85%);
  --secondary: hsl(156, 51%, 14%);
  --secondaryFg: hsl(156, 51%, 75%);
  --secondaryBg: hsla(156, 51%, 14%, 5%);
  --secondaryHi: hsla(156, 51%, 30%, 50%);
  --accent: hsl(155, 100%, 94%);
  --accentBg: hsla(155, 100%, 94%, 1%);
  --accentHi: hsla(155, 100%, 100%, 25%);
}

body {
  font-family: 'Manrope';
  font-weight: 400;
  background-color: var(--background);
  color: var(--text);
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  min-height: 100vh;
  overflow-x: hidden;
}

nav {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  background: rgba(18, 18, 18, 0.95);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  z-index: 1000;
  padding: 1rem 0;
}

.nav-container {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 2rem;
}

.nav-left {
  display: flex;
  align-items: center;
}

.nav-center {
  display: flex;
  gap: 2.5rem;
  align-items: center;
}

.nav-right {
  display: flex;
  align-items: center;
}

.sitename {
  font-weight: 700;
  color: var(--primary);
  text-decoration: none;
  font-size: 1.4rem;
  letter-spacing: -0.5px;
  transition: color 0.3s ease;
}

.sitename:hover {
  color: var(--primaryFg);
}

.menu {
  color: var(--textDim);
  text-decoration: none;
  font-size: 0.95rem;
  font-weight: 500;
  transition: all 0.3s ease;
  padding: 0.5rem 0;
  position: relative;
}

.menu::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  width: 0;
  height: 2px;
  background: var(--primary);
  transition: width 0.3s ease;
}

.menu:hover {
  color: var(--text);
}

.menu:hover::after {
  width: 100%;
}

.logout-btn {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  background: rgba(255, 71, 87, 0.1);
  color: #ff4757;
  border: 1px solid rgba(255, 71, 87, 0.2);
  padding: 0.6rem 1.2rem;
  border-radius: 10px;
  text-decoration: none;
  font-size: 0.95rem;
  font-weight: 500;
  transition: all 0.3s ease;
}

.logout-btn:hover {
  background: rgba(255, 71, 87, 0.2);
  transform: translateY(-2px);
}

.logout-btn i {
  font-size: 1.1rem;
}

/* Add padding to main content to account for fixed navbar */
.main-content {
  padding-top: 5rem;
}

/* Responsive styles */
@media screen and (max-width: 1024px) {
  .nav-container {
    padding: 0 1.5rem;
  }
  
  .nav-center {
    gap: 2rem;
  }
  
  .menu {
    font-size: 0.9rem;
  }
}

@media screen and (max-width: 768px) {
  .nav-container {
    padding: 0 1rem;
  }
  
  .nav-center {
    display: none;
  }
  
  .sitename {
    font-size: 1.2rem;
  }
  
  .logout-btn span {
    display: none;
  }
  
  .logout-btn {
    padding: 0.6rem;
  }
}
</style> 