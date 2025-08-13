<?php
// Define the base URL for the application
$base_url = '/hrapp/src/php/candidate/';
?>
<footer>
    <div class="footer-col">
        <h3>HRFlow</h3>
        <p>Made by HRFlow Team</p>
        <p class="footer-copyright">2024 © All Rights Reserved</p>
    </div>
    <div class="footer-col">
        <h3>About</h3>
        <p>Our mission</p>
        <p>Privacy Policy</p>
        <p>Terms of service</p>
        <p>Contact Us</p>
    </div>
    <div class="footer-col">
        <h3>Resources</h3>
        <p>Career Guide</p>
        <p>Interview Tips</p>
        <p>Resume Builder</p>
        <p>Job Search</p>
    </div>
</footer>

<style>
    footer {
        margin-top: 4rem;
        width: 100%;
        min-height: 30vh;
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: flex-start;
        padding: 3rem 10%;
        position: relative;
        font-family: inherit;
        color: #d5d5d5;
        gap: 2rem;
        background: linear-gradient(
            rgba(0, 0, 0, 0.95) 0%,
            rgb(0, 0, 0) 100%
        );
    }

    .footer-col {
        flex-direction: column;
        align-items: flex-start;
        justify-content: flex-start;
        padding: 1.5rem;
        width: 28%;
        background-color: rgba(18, 18, 18, 0.5);
        border-radius: 15px;
    }

    .footer-col:first-child {
        background-color: transparent;
    }

    .footer-col h3 {
        font-weight: 500;
        font-size: 1.2rem;
        margin-bottom: 1rem;
        color: #2EE59D;
    }

    .footer-col p {
        color: #d5d5d5;
        font-size: 0.9rem;
        margin: 0.5rem 0;
        cursor: pointer;
        transition: color 0.3s ease;
    }

    .footer-col p:hover {
        color: #2EE59D;
    }

    .footer-copyright {
        color: #808080;
        font-size: 0.8rem;
        margin-top: 1.5rem;
    }

    @media screen and (max-width: 768px) {
        footer {
            flex-direction: column;
            padding: 2rem 1.5rem;
            gap: 1rem;
        }
        .footer-col {
            width: 100%;
        }
    }
</style> 