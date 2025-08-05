<?php
/**
 * WordPress Timer Widget
 * Studiengänge Timer mit automatischem Slider
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

function render_study_timer_widget() {
    ob_start();
    ?>
    
    <div id="study-timer-widget"></div>

    <style>
    #study-timer-widget {
        position: fixed;
        bottom: 24px;
        left: 24px;
        z-index: 9999;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .timer-container {
        position: relative;
        background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
        border-radius: 16px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        transform: scale(1);
        transition: all 0.3s ease;
        border: 2px solid rgba(255, 255, 255, 0.1);
        min-width: 400px;
        max-width: 450px;
    }

    .timer-container:hover {
        transform: scale(1.05);
    }

    .close-button {
        position: absolute;
        top: 12px;
        right: 12px;
        background: none;
        border: none;
        color: rgba(255, 255, 255, 0.7);
        cursor: pointer;
        font-size: 20px;
        line-height: 1;
        padding: 4px;
        transition: color 0.2s ease;
        z-index: 10;
    }

    .close-button:hover {
        color: white;
    }

    .timer-content {
        padding: 8px 12px 12px 12px;
        padding-right: 48px;
    }

    .main-display {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 12px;
    }

    .left-section, .right-section {
        display: flex;
        align-items: center;
        flex-direction: column;
        text-align: center;
    }

    .number-row {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
    }

    .big-number {
        font-size: 48px;
        font-weight: bold;
        color: white;
        line-height: 1;
        font-family: 'Arial', sans-serif;
    }

    .countdown-number {
        font-size: 48px;
        font-weight: bold;
        color: #fbbf24;
        line-height: 1;
        font-family: 'Arial', sans-serif;
    }

    .small-divider {
        width: 2px;
        height: 48px;
        background-color: white;
        margin: 0 16px;
    }

    .label-text {
        color: white;
        font-size: 14px;
        font-weight: 500;
        line-height: 1.2;
    }

    .center-divider {
        width: 1px;
        height: 80px;
        background-color: white;
        margin: 0 24px;
		flex-shrink: 0;
    }

    .program-name {
        font-size: 14px;
        font-weight: 500;
        transition: color 0.5s ease;
        text-align: center;
        flex: 1;
    }

    .deadline-text {
        color: white;
        font-size: 14px;
        font-weight: 500;
        text-align: center;
        flex: 1;
    }

    .animated-border {
        position: absolute;
        inset: 0;
        border-radius: 16px;
        opacity: 0.2;
        transition: all 0.5s ease;
        pointer-events: none;
        animation: border-glow 3s ease-in-out infinite alternate;
    }

    @keyframes border-glow {
        0% { opacity: 0.1; }
        100% { opacity: 0.3; }
    }

    .hidden {
        display: none !important;
    }
		
	.center-glow {
		position: absolute;
		inset: 0;
		z-index: 0;
		pointer-events: none;
		border-radius: 16px;
		opacity: 0.6;
		transition: background 0.5s ease;
	}


    /* Responsive Design */
    @media (max-width: 768px) {
        #study-timer-widget {
            bottom: 16px;
            left: 16px;
        }
        
        .timer-container {
            min-width: 320px;
            max-width: 370px;
        }
        
        .big-number, .countdown-number {
            font-size: 40px;
        }
        
        .center-divider {
            margin: 0 20px;
            height: 80px;
        }
        
    }
    @media (max-width: 320.5px) {
      .timer-container {
            min-width: 250px;
            max-width: 300px;
        }
        .big-number, .countdown-number {
            font-size: 30px;
        }
        .program-name {
          font-size: 12px;
          text-wrap-mode: wrap;
        }
  
      .deadline-text {
          font-size: 12px;
        }
    }
    </style>

    <script>
    (function() {
        'use strict';
        
        // Study programs configuration
        const studyPrograms = [
            { name: 'Titel 1', color: '#E17055', places: 16 },
            { name: 'Titel 2', color: '#55C3DC', places: 15 },
            { name: 'Titel 3', color: '#E84393', places: 18 },
            { name: 'Titel 4', color: '#5F7CEA', places: 14 }
        ];

		
        let programs = [...studyPrograms];
        let currentSlide = 0;
        let isVisible = true;
        let slideInterval, countdownInterval, placesInterval;

        // Target date: October 1, 2025
        const targetDate = new Date('2025-10-01T23:59:59');
		const startDate = new Date('2025-08-01T00:00:00');

        // Initialize widget
        function initWidget() {
            // Check session storage
            if (sessionStorage.getItem('timerWidgetHidden') === 'true') {
                isVisible = false;
                return;
            }

            renderWidget();
            startIntervals();
        }

        // Render the widget HTML
        function renderWidget() {
            if (!isVisible) return;

            const container = document.getElementById('study-timer-widget');
            if (!container) return;

            const currentProgram = programs[currentSlide];
            const timeLeft = calculateTimeLeft();

            container.innerHTML = `
                <div class="timer-container">
                    <button class="close-button" onclick="closeWidget()">×</button>
                    
                    <div class="timer-content">
                        <div class="main-display">
                            <div class="left-section">
                                <div class="number-row">
                                    <div class="big-number">${String(currentProgram.places).padStart(2, '0')}</div>
                                    <div class="small-divider"></div>
                                    <div class="label-text" style="color: ${currentProgram.color};">freie<br>Plätze</div>
                                </div>
                                <div class="program-name" style="color: ${currentProgram.color};">
                                  ${currentProgram.name}
                              </div>
                            </div>
                            
                            <div class="center-divider"></div>
                            
                            <div class="right-section">
                                <div class="number-row">
                                    <div class="countdown-number">${String(timeLeft.days).padStart(2, '0')}</div>
                                    <div class="small-divider"></div>
                                    <div class="label-text">Tage<br>bis</div>
                                </div>
                                <div class="deadline-text">
                                  Text 2
                              </div>
                            </div>
                        </div>
                    </div>
                    <div class="center-glow" style="background: radial-gradient(circle at center, ${currentProgram.color}33 0%, transparent 60%);"></div>
                    <div class="animated-border" style="background: linear-gradient(45deg, transparent, ${currentProgram.color}40, transparent);"></div>
                </div>
            `;
        }

        // Calculate time left until target date
        function calculateTimeLeft() {
            const now = new Date().getTime();
            const distance = targetDate.getTime() - now;

            if (distance > 0) {
                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                return { days, hours, minutes };
            }

            return { days: 0, hours: 0, minutes: 0 };
        }
		
		function calculatePlaces(startPlaces) {
			const now = new Date().getTime();
			const totalTime = targetDate.getTime() - startDate.getTime();
			const elapsed = now - startDate.getTime();

			// Schutz: Vor Start = 100%, nach Ende = 2 Plätze
			if (elapsed <= 0) return startPlaces;
			if (elapsed >= totalTime) return 2;

			const progress = elapsed / totalTime; // 0 bis 1
			const newPlaces = startPlaces - (startPlaces - 2) * progress;

			return Math.max(2, Math.round(newPlaces));
		}
        // Start all intervals
        function startIntervals() {
            // Auto-slide every 4 seconds
            slideInterval = setInterval(() => {
                currentSlide = (currentSlide + 1) % programs.length;
                renderWidget();
            }, 4000);

            // Update countdown every second
            countdownInterval = setInterval(() => {
                renderWidget();
            }, 1000);

            // Simulate decreasing places every 30 seconds
            placesInterval = setInterval(() => {
				programs = studyPrograms.map(program => ({
					...program,
					places: calculatePlaces(program.places)
				}));
				renderWidget();
			}, 30000);
        }

        // Stop all intervals
        function stopIntervals() {
            if (slideInterval) clearInterval(slideInterval);
            if (countdownInterval) clearInterval(countdownInterval);
            if (placesInterval) clearInterval(placesInterval);
        }

        // Close widget function (global scope for onclick)
        window.closeWidget = function() {
            isVisible = false;
            sessionStorage.setItem('timerWidgetHidden', 'true');
            const container = document.getElementById('study-timer-widget');
            if (container) {
                container.innerHTML = '';
            }
            stopIntervals();
        };

        // Initialize when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initWidget);
        } else {
            initWidget();
        }

        // Cleanup on page unload
        window.addEventListener('beforeunload', stopIntervals);
    })();
    </script>

    <?php
    return ob_get_clean();
}

// Hook for WordPress
add_action('wp_footer', function() {
    echo render_study_timer_widget();
});

// Shortcode support
add_shortcode('study_timer', 'render_study_timer_widget');
?>
