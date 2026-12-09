
class SnowTheme {
    constructor() {
        this.snowContainer = null;
        this.toggleBtn = null;
        this.audio = null;
        this.isSnowing = false;
        this.isMusicPlaying = false;
        this.snowflakeCount = 50;
        this.init();
    }

    init() {
        // Create snow container
        this.createSnowContainer();
        
        // Create audio element
        this.createAudioPlayer();
        
        // Load saved state from localStorage
        const savedState = localStorage.getItem('snowThemeEnabled');
        this.isSnowing = savedState === 'true';
        
        // Apply saved state
        if (this.isSnowing) {
            this.enableSnow();
        }
        
        // Setup toggle button listener
        this.setupToggleButton();
    }

    createSnowContainer() {
        // Check if container already exists
        if (document.querySelector('.snow-container')) {
            this.snowContainer = document.querySelector('.snow-container');
            return;
        }

        // Create new container
        this.snowContainer = document.createElement('div');
        this.snowContainer.className = 'snow-container hidden';
        document.body.appendChild(this.snowContainer);
    }

    createAudioPlayer() {
        this.audio = new Audio('public/audio/last_christmas.mp3');
        this.audio.loop = true;
        this.audio.volume = 0.5;

        // Save playback position periodically
        this.audio.addEventListener('timeupdate', () => {
            if (this.isMusicPlaying) {
                localStorage.setItem('musicCurrentTime', this.audio.currentTime);
            }
        });

        // Restore playback position if available
        const savedTime = parseFloat(localStorage.getItem('musicCurrentTime')) || 0;
        if (savedTime > 0) {
            try {
                this.audio.currentTime = savedTime;
            } catch (e) {
                // some browsers may throw if setting currentTime too early
            }
        }

        // Music will auto-play when snow theme is enabled
        // No need to auto-resume separately
    }

    setupToggleButton() {
        this.toggleBtn = document.querySelector('.theme-toggle-btn');
        
        if (!this.toggleBtn) {
            console.error('Snow theme toggle button not found');
            return;
        }

        // Update button state
        this.updateButtonState();

        // Add click event
        this.toggleBtn.addEventListener('click', () => {
            this.toggle();
        });
    }



    toggle() {
        if (this.isSnowing) {
            this.disableSnow();
        } else {
            this.enableSnow();
        }
    }

    enableSnow() {
        this.isSnowing = true;
        this.snowContainer.classList.remove('hidden');
        this.createSnowflakes();
        this.saveState();
        this.updateButtonState();
        // Auto-play music when snow is enabled
        this.playMusic();
    }

    disableSnow() {
        this.isSnowing = false;
        this.snowContainer.classList.add('hidden');
        this.clearSnowflakes();
        this.saveState();
        this.updateButtonState();
        // Stop music when snow is disabled
        this.stopMusic();
    }

    createSnowflakes() {
        // Clear existing snowflakes first
        this.clearSnowflakes();

        const snowflakeChars = ['❄', '❅', '❆', '✻', '✼', '❊'];
        const sizes = ['small', 'medium', 'large'];

        for (let i = 0; i < this.snowflakeCount; i++) {
            const snowflake = document.createElement('div');
            snowflake.className = 'snowflake';
            
            // Random snowflake character
            const char = snowflakeChars[Math.floor(Math.random() * snowflakeChars.length)];
            snowflake.textContent = char;
            
            // Random size
            const size = sizes[Math.floor(Math.random() * sizes.length)];
            snowflake.classList.add(size);
            
            // Random horizontal position
            snowflake.style.left = Math.random() * 100 + '%';
            
            // Start from random vertical position to avoid all starting at top
            snowflake.style.top = -(Math.random() * 100) + '%';
            
            // Random animation delay
            snowflake.style.animationDelay = Math.random() * 5 + 's';
            
            // Random animation duration (override class default for more variety)
            const duration = 10 + Math.random() * 10;
            snowflake.style.animationDuration = duration + 's';
            
            this.snowContainer.appendChild(snowflake);
        }
    }

    clearSnowflakes() {
        if (this.snowContainer) {
            this.snowContainer.innerHTML = '';
        }
    }

    saveState() {
        localStorage.setItem('snowThemeEnabled', this.isSnowing.toString());
    }

    updateButtonState() {
        if (!this.toggleBtn) return;

        const icon = this.toggleBtn.querySelector('.theme-toggle-icon');

        if (this.isSnowing) {
            this.toggleBtn.classList.add('active');
            if (icon) icon.textContent = '❄️';
        } else {
            this.toggleBtn.classList.remove('active');
            if (icon) icon.textContent = '☀️';
        }
    }

    playMusic() {
        if (this.audio && !this.isMusicPlaying) {
            this.audio.play().catch(err => {
                console.log('Music autoplay prevented:', err);
            });
            this.isMusicPlaying = true;
        }
    }

    stopMusic() {
        if (this.audio && this.isMusicPlaying) {
            this.audio.pause();
            this.audio.currentTime = 0;
            this.isMusicPlaying = false;
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    window.snowTheme = new SnowTheme();
});
