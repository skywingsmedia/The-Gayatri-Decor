from PIL import Image

# Load the image
img_path = r"C:\Users\HETAL\.gemini\antigravity-ide\brain\dc741f40-ccf9-4655-807d-d014f4c54e17\media__1784647304930.png"
img = Image.open(img_path)

# Crop coordinates based on a 330x330 circle
left = 30
top = 230
right = 360
bottom = 560

clock_img = img.crop((left, top, right, bottom))
clock_img.save(r"d:\xampp1\htdocs\gayatri\assets\images\products\gearion_dark.png")
print("Cropped clock saved successfully!")
