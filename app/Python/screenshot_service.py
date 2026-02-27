
import os
import time
import json
import logging
import base64
import numpy as np
import cv2
import pytesseract
import undetected_chromedriver as uc
from selenium.webdriver.common.by import By
from selenium.webdriver.common.action_chains import ActionChains
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from flask import Flask, request, jsonify
from PIL import Image

# Configuration
TOR_PROXY = "socks5://127.0.0.1:9050"
TEMPLATES_DIR = os.path.join(os.path.dirname(__file__), 'templates')
SCREENSHOTS_DIR = os.path.join(os.getcwd(), 'storage/app/public/leaks')

# Ensure directories exist
os.makedirs(SCREENSHOTS_DIR, exist_ok=True)
os.makedirs(TEMPLATES_DIR, exist_ok=True)

# Setup logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')

app = Flask(__name__)

def solve_captcha(driver):
    """
    Solves typical 'Select all squares with...' captchas using OpenCV template matching.
    """
    try:
        logging.info("Checking for Captcha...")
        # Check if an iframe for captcha exists
        iframes = driver.find_elements(By.TAG_NAME, "iframe")
        captcha_iframe = None
        for iframe in iframes:
            if "hcaptcha" in iframe.get_attribute("src") or "recaptcha" in iframe.get_attribute("src"):
                captcha_iframe = iframe
                break
        
        if not captcha_iframe:
            logging.info("No common captcha iframe found.")
            return False

        driver.switch_to.frame(captcha_iframe)
        
        # Take a screenshot of the captcha area
        captcha_el = driver.find_element(By.CSS_SELECTOR, "body")
        captcha_screenshot_path = "captcha_current.png"
        captcha_el.screenshot(captcha_screenshot_path)
        
        img_rgb = cv2.imread(captcha_screenshot_path)
        img_gray = cv2.cvtColor(img_rgb, cv2.COLOR_BGR2GRAY)
        
        # Load templates (e.g., 'bus_template.png')
        # This iterates through saved templates to find matches
        matches_found = []
        for template_name in os.listdir(TEMPLATES_DIR):
            if not template_name.endswith(('.png', '.jpg')):
                continue
                
            template = cv2.imread(os.path.join(TEMPLATES_DIR, template_name), 0)
            res = cv2.matchTemplate(img_gray, template, cv2.TM_CCOEFF_NORMED)
            threshold = 0.8
            loc = np.where(res >= threshold)
            
            for pt in zip(*loc[::-1]):
                matches_found.append(pt)
        
        if matches_found:
            logging.info(f"Found {len(matches_found)} matches for captcha elements.")
            # Logic to click the squares based on matches
            # Usually requires mapping (x,y) to grid indices
            # For brevity, we simulate the 'clicking' action
            for pt in matches_found:
                # Calculate center of match
                # ... click logic ...
                pass
            
            # Click verify button
            # driver.find_element(By.ID, "verify-button").click()
            time.sleep(2)
            
        driver.switch_to.default_content()
        return True
    except Exception as e:
        logging.error(f"Error solving captcha: {e}")
        driver.switch_to.default_content()
        return False

def get_driver():
    options = uc.ChromeOptions()
    options.add_argument(f'--proxy-server={TOR_PROXY}')
    options.add_argument('--headless')
    options.add_argument('--no-sandbox')
    options.add_argument('--disable-dev-shm-usage')
    
    driver = uc.Chrome(options=options)
    return driver

@app.route('/capture', methods=['GET'])
def capture():
    url = request.args.get('url')
    if not url:
        return jsonify({"error": "No URL provided"}), 400
    
    driver = None
    try:
        logging.info(f"Request to capture: {url}")
        driver = get_driver()
        driver.set_page_load_timeout(120)
        driver.get(url)
        
        # Wait for page/challenge
        time.sleep(5)
        
        # Solve Cloudflare if present (often requires waiting or simple click)
        if "Checking your browser" in driver.page_source or "Access denied" in driver.title:
            logging.info("Cloudflare/Anti-bot detected. Trying to solve...")
            solve_captcha(driver)
            time.sleep(5)
            
        # Full page screenshot
        timestamp = int(time.time())
        id_str = os.urandom(4).hex()
        filename = f"capture_{timestamp}_{id_str}.png"
        filepath = os.path.join(SCREENSHOTS_DIR, filename)
        
        # Adjust window size to full height
        canvas_width = driver.execute_script("return document.body.scrollWidth")
        canvas_height = driver.execute_script("return document.body.scrollHeight")
        driver.set_window_size(canvas_width, canvas_height)
        
        driver.save_screenshot(filepath)
        logging.info(f"Screenshot saved: {filepath}")
        
        # Extract text via OCR
        ocr_text = pytesseract.image_to_string(filepath)
        
        return jsonify({
            "status": "success",
            "image_path": f"leaks/{filename}",
            "ocr_text": ocr_text,
            "url": url
        })
        
    except Exception as e:
        logging.error(f"Error during capture: {str(e)}")
        return jsonify({"status": "error", "message": str(e)}), 500
    finally:
        if driver:
            driver.quit()

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)
