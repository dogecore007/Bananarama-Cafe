<?php
session_start();
include 'config.php';

$drinks = [];
$conn_status = false;

if (isset($conn) && $conn) {
    $conn_status = true;
    $sql = "SELECT id, name, price FROM drinks";
    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $drinks[] = $row;
            }
        }
        $result->free();
    }
    $conn->close();
}

$is_admin_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

$user_display_name = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'My Profile';

$cart_message = '';
if (isset($_SESSION['cart_message'])) {
    $cart_message = $_SESSION['cart_message'];
    unset($_SESSION['cart_message']);
}

function get_image_filename($drink_name) {
    $map = [
        'Arctic Blast' => 'Arctic Blast.jpg',
        'Mocchachino' => 'Mocchachino.jpg',
        'Polar Crush' => 'Polar Crush.jpg',
        'Frosted Nirvana' => 'Frosted Nirvana.jpg',
        'Sub-Zero Swirl' => 'Sub-Zero Swirl.jpg',
        'Glacier Grind' => 'Glacier Grind.jpg',
        'Chillwave' => 'Chillwave.jpg',
    ];
    return isset($map[$drink_name]) ? $map[$drink_name] : 'default.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bananarama Café</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5d4037;
            --secondary-color: #795548;
            --highlight-color: #FFEB3B;
            --chat-bot-color: #4CAF50;
            --chat-user-color: #2196F3;
            --chat-bg: #E8EAF6;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
            text-align: center;
            margin: 0;
            padding: 0;
            background-image: url('background.jpg');
            background-size: cover;
            background-position: center center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.95);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);
            border-radius: 12px;
            border: 3px solid var(--primary-color);
            position: relative;
            overflow: visible; 
        }

        h1 {
            font-family: 'IM Fell English SC', serif;
            color: var(--primary-color);
            font-size: 3.5em;
            margin-bottom: 5px;
        }

        #welcome-message {
            font-size: 1.1em;
            color: var(--secondary-color);
            margin-bottom: 25px;
            font-style: italic;
        }

        .nav-links {
            display: flex;
            justify-content: center;  
            gap: 15px;
            margin-top: 20px;
            margin-bottom: 20px;
            position: relative; 
            z-index: 9999; 
        }
        
        .nav-link, .nav-info {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s, transform 0.1s;
            font-weight: bold;
            position: relative;
            z-index: 10000; 
            white-space: nowrap;
        }

        #menu-display { 
            position: relative; 
            height: 500px; 
            overflow: hidden; 
            margin-top: 20px; 
            border: 2px solid var(--secondary-color); 
            border-radius: 10px; 
            background-color: #fff; 
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.05); 
            z-index: 10;
        }
        .drink-item { position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: none; flex-direction: column; align-items: center; justify-content: space-between; padding: 20px; box-sizing: border-box; transition: opacity 0.3s ease-in-out; opacity: 0; }
        .drink-item.active { display: flex; opacity: 1; }
        .drink-image { width: 90%; max-width: 350px; height: auto; max-height: 350px; object-fit: cover; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2); margin-bottom: 15px; }
        .drink-details { display: flex; justify-content: space-between; align-items: center; width: 100%; padding: 0 10px; }
        .drink-name { font-size: 2em; font-weight: bold; color: var(--primary-color); }
        .price { font-size: 1.5em; font-weight: bold; color: #E65100; }
        .nav-buttons { display: flex; justify-content: space-between; width: 100%; margin-top: 15px; padding: 0 10px; }
        .action-button { padding: 12px 30px; font-size: 1.1em; border: none; border-radius: 6px; cursor: pointer; transition: background-color 0.2s, transform 0.1s; font-weight: bold; text-decoration: none; text-align: center; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); }
        #next-button, #prev-button { background-color: var(--secondary-color); color: #fff; }
        #next-button:hover, #prev-button:hover { background-color: #6d4c41; }
        #add-to-cart-button { background-color: var(--highlight-color); color: var(--primary-color); }
        #add-to-cart-button:hover { background-color: #fdd835; }
        #prev-button { visibility: hidden; }
        .nav-link:hover { background-color: #4e342e; transform: translateY(-2px); }
        .admin-link { background-color: var(--secondary-color); }
        .orders-link { background-color: #8D6E63; }
        .tracking-link { background-color: #00BCD4; }
        .nav-info { cursor: default; background-color: #ccc; color: var(--primary-color); }
        #cart-message { background-color: var(--highlight-color); color: var(--primary-color); padding: 10px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; display: none; }

        #chat-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background-color: var(--primary-color);
            color: var(--highlight-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
            transition: transform 0.2s ease-in-out;
            z-index: 1000;
        }

        #chat-button:hover {
            transform: scale(1.05);
        }

        #chatbot-container {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 350px;
            height: 450px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            display: none;
            flex-direction: column;
            z-index: 9999;
            overflow: hidden;
            border: 1px solid var(--primary-color);
        }
        
        #chat-header {
            background-color: var(--primary-color);
            color: white;
            padding: 10px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        #chat-close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.5em;
            cursor: pointer;
        }
        
        #chat-window {
            flex-grow: 1;
            padding: 10px;
            overflow-y: auto;
            background-color: var(--chat-bg);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        #chat-input-area {
            display: flex;
            padding: 10px;
            border-top: 1px solid #ccc;
            background-color: #f9f9f9;
        }

        #chat-input {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px 0 0 5px;
            box-sizing: border-box;
            font-size: 1em;
        }

        #chat-send-btn {
            background-color: var(--highlight-color);
            color: var(--primary-color);
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 0 5px 5px 0;
            transition: background-color 0.2s;
        }
        
        #chat-send-btn:hover:not(:disabled) {
            background-color: #fdd835;
        }

        .chat-message {
            max-width: 80%;
            padding: 8px 12px;
            border-radius: 15px;
            word-wrap: break-word;
            font-size: 0.9em;
        }

        .user-msg {
            background-color: var(--chat-user-color);
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 2px;
        }

        .bot-msg {
            background-color: var(--chat-bot-color);
            color: white;
            align-self: flex-start;
            border-bottom-left-radius: 2px;
        }
        
        .loading-dots {
            align-self: flex-start;
            background-color: #aaa;
            color: white;
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0% { opacity: 0.5; }
            50% { opacity: 1; }
            100% { opacity: 0.5; }
        }


        @media (max-width: 600px) {
            body {
                padding: 10px;
            }
            .container {
                margin: 20px auto;
                padding: 15px;
                border-radius: 8px;
            }
            h1 {
                font-size: 2.5em;
            }
            h2 {
                font-size: 1.5em;
            }
            #welcome-message {
                font-size: 1em;
                margin-bottom: 15px;
            }
            .nav-links {
                flex-direction: column;
                gap: 8px;
                margin-bottom: 15px;
            }
            .nav-link, .nav-info {
                padding: 8px 15px;
                font-size: 0.9em;
                width: 100%;
                box-sizing: border-box;
                white-space: normal;
            }
            
            #menu-display { 
                height: 400px;
                padding: 10px 0;
            }

            .drink-item {
                justify-content: space-around;
                padding: 10px;
            }
            
            .drink-image { 
                width: 100%; 
                max-width: 250px; 
                max-height: 250px; 
                margin-bottom: 10px; 
            }

            .drink-name { font-size: 1.5em; }
            .price { font-size: 1.2em; }
            .drink-details {
                flex-direction: column;
                align-items: center;
                gap: 5px;
            }
            
            .nav-buttons {
                margin-top: 10px;
                padding: 0;
            }

            .action-button {
                padding: 10px 15px;
                font-size: 1em;
            }
            
            #chat-button {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
            }

            #chatbot-container {
                bottom: 80px;
                right: 10px;
                width: 95%;
                max-width: 350px;
                height: 70vh;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Bananarama Café</h1>
        <p id="welcome-message"></p>
        
        <?php if ($cart_message): ?>
            <div id="cart-message" style="display: block;"><?php echo htmlspecialchars($cart_message); ?></div>
        <?php endif; ?>

        <h2>Our Ice Blended Drinks Menu</h2>
        
        <div class="nav-links">
            <?php if (!$is_admin_logged_in): ?>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="signup.php" class="nav-link">Sign Up</a>
                    <a href="forgot_password.php" class="nav-link" style="background-color: #BCAAA4;">Forgot Password</a>
                <?php else: ?>
                    <span class="nav-info"><?php echo $user_display_name; ?></span>
                    <a href="logout.php" class="nav-link">Logout</a>
                <?php endif; ?>
                <a href="cart.php" class="nav-link">View My Cart</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="order_tracking.php" class="nav-link tracking-link">Track My Order</a>
                <?php endif; ?>
                
                <a href="admin_login.php" class="nav-link admin-link">Admin Login</a>

            <?php else: ?>
                <a href="admin_dashboard.php" class="nav-link orders-link">View Orders</a>
                <a href="logout.php?admin=true" class="nav-link admin-link">Admin Logout (<?php echo htmlspecialchars($_SESSION['admin_user']); ?>)</a>
            <?php endif; ?>
        </div>
        
        <div id="menu-display">
            <?php if (!$conn_status): ?>
                <div class="drink-item active" style="justify-content: center; font-size: 1.5em; color: red;">Database Connection Error. Please check 'config.php'.</div>
            <?php elseif (!empty($drinks)): ?>
                <?php foreach ($drinks as $index => $drink): 
                    $image_file = get_image_filename($drink["name"]);
                ?>
                    <div class="drink-item" data-index="<?php echo $index; ?>">
                        <img src="<?php echo htmlspecialchars($image_file); ?>" alt="<?php echo htmlspecialchars($drink["name"]); ?>" class="drink-image">
                        
                        <div class="drink-details">
                            <span class="drink-name"><?php echo htmlspecialchars($drink["name"]); ?></span>
                            <span class="price">₱<?php echo htmlspecialchars(number_format($drink["price"], 2)); ?></span>
                        </div>
                        
                        <div class="nav-buttons">
                            <button id="prev-button-<?php echo $index; ?>" 
                                    class="action-button" 
                                    onclick="showPreviousDrink()">Previous</button>
                            
                            <a id="add-to-cart-button-<?php echo $index; ?>" 
                               class="action-button" 
                               href="add_to_cart.php?id=<?php echo $drink["id"]; ?>&name=<?php echo urlencode($drink["name"]); ?>&price=<?php echo $drink["price"]; ?>">Add to Cart</a>

                            <?php if ($index < count($drinks) - 1): ?>
                                <button id="next-button-<?php echo $index; ?>" 
                                        class="action-button" 
                                        onclick="showNextDrink()">Next</button>
                            <?php else: ?>
                                <div style="width: 120px;"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="drink-item active" style="justify-content: center; font-size: 1.5em;">No drinks available.</div>
            <?php endif; ?>
        </div>
        
    </div>

    <div id="chat-button" onclick="toggleChatbot()">
        <i class="material-icons">chat</i>
    </div>

    <div id="chatbot-container">
        <div id="chat-header">
            <span>Bananarama Bot </span>
            <button id="chat-close-btn" onclick="toggleChatbot()">&times;</button>
        </div>
        <div id="chat-window">
        </div>
        <div id="chat-input-area">
            <input type="text" id="chat-input" placeholder="Loading chat bot..." disabled>
            <button id="chat-send-btn" disabled>
                <i class="material-icons">send</i>
            </button>
        </div>
    </div>

   <script>
        const PROXY_URL = "handler.php"; 
        
        const SYSTEM_INSTRUCTION = "YOU ARE NOW A PURE TEXT OUTPUT ROBOT NAMED BANANARAMA BOT. YOUR ONLY TASK IS TO PROVIDE TEXT BASED ON TWO STRICT RULES. DO NOT USE EMOJIS, BOLDING, GREETINGS (LIKE 'HELLO' OR 'GREAT CHOICE'), CATEGORIES, DESCRIPTIONS, QUESTIONS, OR ANY EXTRA WORDS. FAILURE TO FOLLOW THESE RULES IS UNACCEPTABLE. YOUR ONLY MENU IS LISTED BELOW:\n\nOFFICIAL MENU LIST:\n- Arctic Blast (₱143.00)\n- Frosted Nirvana (₱420.00)\n- Glacier Grind (₱68.99)\n- Sub-Zero Swirl (₱24.70)\n- Chillwave (₱66.60)\n- Polar Crush (₱666.00)\n- Mocchachino (₱888.00)\n\n**MANDATORY RULES (MUST BE FOLLOWED EXACTLY):**\n1. If the user asks 'menu', 'what are the menus', 'listahan ng menu', or 'list', you **MUST** reply with the **EXACT** phrase: 'Ayon sa aming listahan ng menu, ito lang po ang available:' IMMEDIATELY followed by the contents of the OFFICIAL MENU LIST lines, with absolutely NO other text.\n2. If the user asks for a non-menu item (e.g., 'coffee', 'Mocha', 'Banana Blends'), you **MUST** reply with the **EXACT** phrase: 'Iyon ay wala sa aming menu. Ang available lamang ay ang mga sumusunod:' IMMEDIATELY followed by the contents of the OFFICIAL MENU LIST lines.\n\n***SELF-CORRECTION STEP: BEFORE FINAL OUTPUT, CHECK: Did I use any words, greetings, categories, or formatting outside of the EXACT mandatory phrases? IF YES, I MUST DELETE THEM.***";
        
        const OFFICIAL_MENU_OUTPUT = 
            "Ayon sa aming listahan ng menu, ito lang po ang available:\n" +
            "- Arctic Blast (₱143.00)\n" +
            "- Frosted Nirvana (₱420.00)\n" +
            "- Glacier Grind (₱68.99)\n" +
            "- Sub-Zero Swirl (₱24.70)\n" +
            "- Chillwave (₱66.60)\n" +
            "- Polar Crush (₱666.00)\n" +
            "- Mocchachino (₱888.00)";

        let chatHistory = [];
        const chatContainer = document.getElementById('chatbot-container');
        const chatWindow = document.getElementById('chat-window');
        const chatInput = document.getElementById('chat-input');
        const chatSendBtn = document.getElementById('chat-send-btn');
        let isLoading = false;
        let isInitialized = false;


        function appendMessage(text, sender) {
            const messageElement = document.createElement('div');
            messageElement.classList.add('chat-message', sender === 'user' ? 'user-msg' : sender === 'loading-dots' ? 'loading-dots' : 'bot-msg');
            
            if (sender === 'bot-menu') {
                messageElement.style.whiteSpace = 'pre-wrap';
                messageElement.textContent = text;
            } else {
                messageElement.textContent = text;
            }

            chatWindow.appendChild(messageElement);
            chatWindow.scrollTop = chatWindow.scrollHeight;
            return messageElement;
        }
        
        function addInitialMessage() {
            if (chatHistory.length === 0) { 
                const initialMessage = "Hello! I'm your Bananarama Menu Bot. Ask me anything about our ice blended drinks or our menu items! 🥤";
                appendMessage(initialMessage, 'bot');
                chatHistory.push({ role: "model", parts: [{ text: initialMessage }] }); 
            }
        }

        function initializeChatbot() {
            isInitialized = true;
            chatInput.disabled = false;
            chatSendBtn.disabled = false;
            chatInput.placeholder = "Magtanong dito..."; 
        }

        function toggleChatbot() {
            chatContainer.style.display = chatContainer.style.display === 'flex' ? 'none' : 'flex';
            if (chatContainer.style.display === 'flex') {
                if (!isInitialized) {
                    initializeChatbot();
                }
                addInitialMessage();
                chatInput.focus();
            }
        }
        
        async function callProxy(payload, retries = 0) {
            try {
                const response = await fetch(PROXY_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                if (!response.ok) {
                    const errorBody = await response.text();
                    console.error("Proxy Error Response:", errorBody);
                    let displayError = errorBody;
                    try {
                        const errorJson = JSON.parse(errorBody);
                        if (errorJson.error) {
                            displayError = errorJson.error;
                        }
                    } catch(e) { }

                    throw new Error(`HTTP error! Status: ${response.status}. Message: ${displayError.substring(0, 100)}...`);
                }

                return await response.json();
            } catch (error) {
                if (retries < 3) { 
                    const delay = Math.pow(2, retries) * 1000; 
                    await new Promise(resolve => setTimeout(resolve, delay));
                    return callProxy(payload, retries + 1);
                }
                throw error;
            }
        }

        async function sendMessage() {
            const userMessage = chatInput.value.trim();
            if (userMessage === "" || isLoading || !isInitialized) return;
            
            
            const menuKeywords = ['menu', 'listahan', 'list', 'what are the menus'];
            const lowerCaseMessage = userMessage.toLowerCase();
            const isMenuRequest = menuKeywords.some(keyword => lowerCaseMessage.includes(keyword));

            appendMessage(userMessage, 'user');
            chatInput.value = '';

            if (isMenuRequest) {
                
                appendMessage(OFFICIAL_MENU_OUTPUT, 'bot-menu');
                
                
                chatHistory.push({ role: "user", parts: [{ text: userMessage }] }); 
                chatHistory.push({ role: "model", parts: [{ text: "Ayon sa aming listahan ng menu, ito lang po ang available: [MENU LIST OMITTED FOR HISTORY LENGTH]" }] });

                return;
            }
            
            
            
            
            const newUserMessage = { role: "user", parts: [{ text: userMessage }] };
            chatHistory.push(newUserMessage);

            isLoading = true;
            chatInput.disabled = true;
            chatSendBtn.disabled = true;
            const loadingIndicator = appendMessage("...", 'loading-dots');

            const payload = {
                contents: chatHistory, 
                systemInstruction: SYSTEM_INSTRUCTION 
            };

            try {
                const result = await callProxy(payload);
                
                const candidate = result.candidates?.[0];

                if (candidate && candidate.content?.parts?.[0]?.text) {
                    const botResponse = candidate.content.parts[0].text;
                    chatWindow.removeChild(loadingIndicator);
                    appendMessage(botResponse, 'bot');

                    chatHistory.push({ role: "model", parts: [{ text: botResponse }] });
                } else {
                    const safetyRating = result.promptFeedback?.safetyRatings?.[0]?.probability;
                    if (safetyRating) {
                        chatHistory.pop(); 
                        throw new Error(`The prompt was blocked due to safety concerns: ${result.promptFeedback.blockReason}`);
                    }
                    throw new Error("Invalid response structure or no text content from API.");
                }

            } catch (error) {
                console.error("Gemini API Error (via Proxy):", error);
                chatWindow.removeChild(loadingIndicator);
                appendMessage('Oops! Mukhang may problema sa koneksyon. Try mo ulit, tropa! (Check console for error details)', 'bot'); 
                
                chatHistory.pop(); 
            } finally {
                isLoading = false;
                chatInput.disabled = false;
                chatSendBtn.disabled = false;
                chatInput.focus();
            }
        }

        chatSendBtn.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendMessage();
            }
        });


        let currentDrinkIndex = 0;
        const drinkItems = document.querySelectorAll('.drink-item');
        const totalDrinks = drinkItems.length;

        function updateMenuDisplay() {
            drinkItems.forEach(item => {
                item.classList.remove('active');
                item.style.opacity = 0;
            });

            if (totalDrinks > 0) {
                const currentItem = drinkItems[currentDrinkIndex];
                currentItem.classList.add('active');
                currentItem.style.opacity = 1;
                
                
                const prevButton = document.getElementById(`prev-button-${currentDrinkIndex}`);
                if (prevButton) {
                    prevButton.style.visibility = currentDrinkIndex > 0 ? 'visible' : 'hidden';
                }
            }
        }

        function showNextDrink() {
            if (currentDrinkIndex < totalDrinks - 1) {
                currentDrinkIndex++;
                updateMenuDisplay();
            }
        }

        function showPreviousDrink() {
            if (currentDrinkIndex > 0) {
                currentDrinkIndex--;
                updateMenuDisplay();
            }
        }
        
        window.showNextDrink = showNextDrink;
        window.showPreviousDrink = showPreviousDrink;


        function getWelcomeMessage() {
            const date = new Date();
            const hour = date.getHours();
            let greeting = "Hello, and welcome!";
            
            if (hour >= 5 && hour < 12) {
                greeting = "Good morning! Start your day right with a blend.";
            } else if (hour >= 12 && hour < 17) {
                greeting = "Good afternoon! Time for a refreshing break.";
            } else if (hour >= 17 || hour < 5) {
                greeting = "Good evening! End your day with a sweet treat.";
            }
            
            <?php if (isset($_SESSION['username'])): ?>
                greeting = greeting.replace('Hello, and welcome!', `Hello, <?php echo $user_display_name; ?>!`);
            <?php endif; ?>
            
            document.getElementById('welcome-message').textContent = greeting;
        }

        getWelcomeMessage();
        updateMenuDisplay();
        window.toggleChatbot = toggleChatbot;
    </script>
</body>
</html>