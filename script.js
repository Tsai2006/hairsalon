// ==========================================
// 檔案名稱：script.js
// 功能：處理所有前端的互動邏輯，包含網址解析、日期防呆、非同步查詢時段、表單送出攔截、以及心理測驗邏輯。
// ==========================================

// DOMContentLoaded：這是一個事件監聽器。
// 作用是等 HTML 骨架全部載入完畢後，才開始執行 JavaScript。這樣才不會發生「程式碼想抓按鈕，但按鈕還沒長出來」的錯誤。
document.addEventListener('DOMContentLoaded', function() {
    
    // 抓取首頁的預約表單
    const bookingForm = document.getElementById('bookingForm');

    // 如果目前所在的頁面有預約表單 (代表在首頁，而不是測驗頁)，才執行以下邏輯
    if (bookingForm) {
        
        // ==========================================
        // 【功能一】心理測驗結果連動 (解析 URL 參數)
        // ==========================================
        // URLSearchParams 可以解析網址列 ? 後面的參數 (例如 index.html?designer=Bob&service=剪髮)
        const urlParams = new URLSearchParams(window.location.search);
        const designerParam = urlParams.get('designer');
        const serviceParam = urlParams.get('service');

        if (designerParam && serviceParam) {
            // 自動把網址帶過來的值，填入下拉選單中
            const designerSelect = document.getElementById('designer');
            const serviceSelect = document.getElementById('serviceItem');
            if (designerSelect) designerSelect.value = designerParam;
            if (serviceSelect) serviceSelect.value = serviceParam;

            // setTimeout：延遲 300 毫秒跳出視窗，確保網頁視覺已經順暢呈現
            setTimeout(() => {
                Swal.fire({
                    title: '智慧連動成功！',
                    text: `已根據您的心理測驗結果，為您預填：\n【${designerParam}】的【${serviceParam}】服務！`,
                    icon: 'info',
                    confirmButtonColor: '#5c686b'
                });
                // 【進階技巧】replaceState 可以悄悄把網址列上的參數抹除，但不重新整理網頁。
                // 這樣客人如果不小心按到 F5 重新整理，才不會又跳出一次成功的彈窗。
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 300);
        }

        // ==========================================
        // 【功能二】日期選單防呆 (鎖定過去的時間)
        // ==========================================
        const bookingDateInput = document.getElementById('bookingDate');
        
        // 寫一個小函數，用來取得今天日期的字串，格式為 YYYY-MM-DD
        const getTodayString = () => {
            const now = new Date();
            const year = now.getFullYear();
            // getMonth() 預設從 0 開始(一月是0)，所以要 +1。
            // padStart(2, '0') 是確保如果是個位數 (如 6月)，前面會自動補 0 變成 "06"。
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        if (bookingDateInput) {
            const todayStr = getTodayString();
            bookingDateInput.value = todayStr; // 預設填入今天
            bookingDateInput.min = todayStr;   // 鎖定不可選今天以前的日期 (HTML5 內建功能)
            bookingDateInput.max = `${new Date().getFullYear() + 1}-12-31`; // 最多只能預約到明年底
        }

        // ==========================================
        // 【功能三】動態查詢可預約時段 (Fetch API 非同步技術)
        // ==========================================
        const designerSelect = document.getElementById('designer');
        const bookingTimeSelect = document.getElementById('bookingTime');

        function updateAvailableTimes() {
            const date = bookingDateInput.value;
            const designer = designerSelect ? designerSelect.value : null;

            // 必須「日期」和「設計師」都選好了，才去問後端
            if (date && designer) {
                bookingTimeSelect.options[0].text = "查詢時段中...";

                // Fetch API：在背景偷偷發送網路請求給 check_times.php
                fetch(`check_times.php?date=${date}&designer=${designer}`)
                    .then(response => response.json()) // 收到後端回應後，解析成 JSON 陣列
                    .then(bookedTimes => {
                        bookingTimeSelect.options[0].text = "請選擇時段";

                        const now = new Date();
                        const isToday = (date === getTodayString()); // 判斷客人的選擇是不是「今天」
                        const currentHour = now.getHours(); // 取得現在是幾點

                        // 走訪所有時間下拉選項 (略過第一個「請選擇時段」)
                        for (let i = 1; i < bookingTimeSelect.options.length; i++) {
                            let option = bookingTimeSelect.options[i];
                            let optionHour = parseInt(option.value.split(':')[0]); // 把 "10:00" 變成數字 10
                            
                            // 狀況 A：如果是今天，且該時段已經過去了 (例如現在下午 3 點，早上 10 點的選項就要反灰)
                            if (isToday && optionHour <= currentHour) {
                                option.disabled = true;
                                option.text = `${option.value} (時段已過)`;
                            }
                            // 狀況 B：這個時間存在於後端回傳的 bookedTimes 陣列裡 (代表被訂走了)
                            else if (bookedTimes.includes(option.value)) {
                                option.disabled = true; 
                                option.text = `${option.value} (已被預約)`;
                            } 
                            // 狀況 C：正常可選
                            else {
                                option.disabled = false; 
                                option.text = option.value; 
                            }
                        }
                        
                        // 防呆：如果客人剛剛選好的時間，查完發現被禁用了，就把選項跳回預設的第一個
                        if (bookingTimeSelect.options[bookingTimeSelect.selectedIndex].disabled) {
                            bookingTimeSelect.selectedIndex = 0;
                        }
                    })
                    .catch(error => {
                        console.error('查詢時段失敗:', error);
                        bookingTimeSelect.options[0].text = "請選擇時段";
                    });
            }
        }

        // 事件監聽 (Event Listeners)：只要客人改變了日期或設計師，就立刻觸發查詢函數
        if (bookingDateInput && designerSelect) {
            bookingDateInput.addEventListener('change', updateAvailableTimes);
            designerSelect.addEventListener('change', updateAvailableTimes);
        }

        // ==========================================
        // 【功能四】表單送出攔截 (AJAX 提交表單)
        // ==========================================
        bookingForm.addEventListener('submit', function(event) {
            // preventDefault()：這行是靈魂！它會阻止瀏覽器預設的表單送出行為(跳轉網頁)。
            // 我們把主導權搶過來，交給下面的 JavaScript 來處理。
            event.preventDefault();

            // 正規表達式 (Regex) 檢查台灣手機格式 (必須是 09 開頭，後面接 8 個數字)
            const phone = document.getElementById('customerPhone').value.trim();
            const phoneRegex = /^09\d{8}$/;
            if (!phoneRegex.test(phone)) {
                Swal.fire({ icon: 'warning', title: '格式錯誤', text: '請輸入正確的手機號碼格式（10碼數字）', confirmButtonColor: '#5c686b' });
                return; // 驗證失敗，直接中斷函數，不送資料給後端
            }

            // FormData 是一個方便的工具，可以自動把表單裡所有有 name 的欄位打包起來
            const formData = new FormData(this);

            // 用 Fetch 在背景把打包好的資料 POST 給 booking.php
            fetch('booking.php', { method: 'POST', body: formData })
            .then(response => response.json()) 
            .then(data => {
                if (data.status === 'success') {
                    // 如果後端回傳成功，跳出特效
                    Swal.fire({ icon: 'success', title: '預約成功！', text: data.message, confirmButtonColor: '#5c686b' })
                    .then(() => {
                        bookingForm.reset(); // 清空表單
                        updateAvailableTimes(); // 重新查一次時段，讓剛剛被訂走的時間立刻反灰
                    });
                } else {
                    // 預約失敗 (可能被後端擋下)
                    Swal.fire({ icon: 'error', title: '預約失敗', text: data.message, confirmButtonColor: '#5c686b' });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({ icon: 'error', title: '系統錯誤', text: '無法連線到伺服器，請稍後再試。', confirmButtonColor: '#5c686b' });
            });
        });
    }

    // ==========================================
    // 【功能五】獨立測驗頁邏輯 (quiz.html)
    // ==========================================
    const quizContainer = document.getElementById('quizContainer');

    if (quizContainer) {
        // 將測驗題目、選項與計分邏輯包裝成一個物件 (Object)
        const quizData = {
            questions: [
                {
                    text: "Q1：你平常出門的穿搭風格最接近哪一種？",
                    options: [
                        { text: "文青棉麻、日系疊穿", score: "A" },
                        { text: "街頭工裝、歐美廓形", score: "B" },
                        { text: "西裝外套、極簡韓系", score: "C" }
                    ]
                },
                {
                    text: "Q2：你希望新髮型帶給別人的第一印象是？",
                    options: [
                        { text: "溫柔親切、好相處", score: "A" },
                        { text: "時髦俐落、有氣場", score: "B" },
                        { text: "隨性高級、有活力", score: "C" }
                    ]
                }
            ],
            // 對應不同分數組合的推薦結果
            results: {
                A: { style: "日系輕柔空氣感溫塑燙", designer: "Stuart", service: "燙髮" },
                B: { style: "歐美街頭時尚線條染", designer: "Kevin", service: "染髮" },
                C: { style: "韓系簡約俐落短髮", designer: "Bob", service: "剪髮" }
            }
        };

        let currentQIndex = 0; // 紀錄目前答到第幾題
        let quizScores = { A: 0, B: 0, C: 0 }; // 積分板

        // 渲染題目的函數
        function renderQuizQuestion() {
            const qTextEl = document.getElementById('quizQuestionText');
            const optionsDiv = document.getElementById('quizOptions');
            if (!qTextEl || !optionsDiv) return;

            // 如果還有題目沒答完
            if (currentQIndex < quizData.questions.length) {
                const currentQ = quizData.questions[currentQIndex];
                qTextEl.innerText = currentQ.text;
                optionsDiv.innerHTML = ''; // 清空舊的選項

                // 動態產生按鈕
                currentQ.options.forEach(opt => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'quiz-opt-btn';
                    btn.innerText = opt.text;
                    // 當選項被點擊時
                    btn.onclick = () => {
                        quizScores[opt.score]++; // 對應的字母分數 +1
                        currentQIndex++; // 進入下一題
                        renderQuizQuestion(); // 重新呼叫自己來渲染下一題 (遞迴概念)
                    };
                    optionsDiv.appendChild(btn);
                });
            } else {
                // 所有題目答完，進入結算畫面
                document.getElementById('quizQuestionBox').style.display = 'none';
                document.getElementById('quizResultBox').style.display = 'block';

                // 找出分數最高的群組 (A, B 或 C)
                const winGroup = Object.keys(quizScores).reduce((a, b) => quizScores[a] > quizScores[b] ? a : b);
                const recommendation = quizData.results[winGroup];

                // 將結果塞進 HTML 畫面
                document.getElementById('quizResultText').innerHTML =
                    `您的專屬命定風格是：<br>
                    <strong style="color:var(--morandi-blue-dark); font-size:1.3rem;">【${recommendation.style}】</strong><br><br>
                    推薦的專屬職人設計師：<strong>${recommendation.designer}</strong>`;

                // 一鍵預約按鈕邏輯：利用 encodeURIComponent 把中文安全地轉換成網址參數，帶回首頁
                document.getElementById('autoFillBookingBtn').onclick = () => {
                    const targetUrl = `index.html?designer=${encodeURIComponent(recommendation.designer)}&service=${encodeURIComponent(recommendation.service)}#booking`;
                    window.location.href = targetUrl;
                };
            }
        }

        renderQuizQuestion(); // 網頁載入時，立刻啟動第一題
    }
});