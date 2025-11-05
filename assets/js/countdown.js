class BackupCountdown {
    constructor() {
        this.eventSource = null;
        this.reconnectTimeout = null;
        this.isConnected = false;
    }
    
    connectSSE() {
        if (this.eventSource) {
            this.eventSource.close();
        }
        
        this.eventSource = new EventSource('api/sse_updates.php');
        
        this.eventSource.onopen = () => {
            this.isConnected = true;
            this.updateConnectionStatus('connected');
            console.log('SSE connected');
        };
        
        this.eventSource.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                this.updateUI(data);
            } catch (e) {
                console.error('Error parsing SSE data:', e);
            }
        };
        
        this.eventSource.onerror = () => {
            this.isConnected = false;
            this.updateConnectionStatus('disconnected');
            console.log('SSE error, reconnecting...');
            
            this.eventSource.close();
            
            if (this.reconnectTimeout) {
                clearTimeout(this.reconnectTimeout);
            }
            
            this.reconnectTimeout = setTimeout(() => {
                this.connectSSE();
            }, 5000);
        };
    }
    
    updateUI(data) {
        this.updateCountdown(data.countdown);
        this.updateWorkerStatus(data.worker_status);
        this.updateRecentBackups(data.recent_backups);
    }
    
    updateCountdown(countdown) {
        const container = document.getElementById('countdown-container');
        
        if (!countdown) {
            container.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h4>No scheduled backups</h4>
                    <p class="text-muted">Create a schedule to start automatic backups</p>
                    <a href="scheduler.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Schedule
                    </a>
                </div>
            `;
            return;
        }
        
        const hours = String(countdown.hours).padStart(2, '0');
        const minutes = String(countdown.minutes).padStart(2, '0');
        const seconds = String(countdown.seconds).padStart(2, '0');
        
        container.innerHTML = `
            <div class="text-center">
                <h3 class="mb-3">Next Backup In</h3>
                <div class="countdown-timer mb-3">
                    <div class="time-unit">
                        <div class="time-value">${hours}</div>
                        <div class="time-label">Hours</div>
                    </div>
                    <div class="time-separator">:</div>
                    <div class="time-unit">
                        <div class="time-value">${minutes}</div>
                        <div class="time-label">Minutes</div>
                    </div>
                    <div class="time-separator">:</div>
                    <div class="time-unit">
                        <div class="time-value pulse">${seconds}</div>
                        <div class="time-label">Seconds</div>
                    </div>
                </div>
                <div class="mt-3">
                    <h5>${countdown.schedule_name}</h5>
                    <p class="text-muted mb-2">
                        <i class="fas fa-database"></i> 
                        ${countdown.databases.join(', ')}
                    </p>
                    <p class="text-muted">
                        <i class="fas fa-clock"></i> 
                        Scheduled: ${new Date(countdown.next_run_at).toLocaleString()}
                    </p>
                </div>
            </div>
        `;
    }
    
    updateWorkerStatus(status) {
        const badge = document.getElementById('worker-status-badge');
        
        if (!badge) return;
        
        const isRunning = status.status === 'running';
        const lastHeartbeat = status.last_heartbeat ? new Date(status.last_heartbeat) : null;
        const now = new Date();
        const heartbeatAge = lastHeartbeat ? Math.floor((now - lastHeartbeat) / 1000) : 999;
        
        const isHealthy = isRunning && heartbeatAge < 10;
        
        if (isHealthy) {
            badge.className = 'badge bg-success';
            badge.innerHTML = '<i class="fas fa-check-circle"></i> Worker RUNNING';
        } else {
            badge.className = 'badge bg-danger';
            badge.innerHTML = '<i class="fas fa-times-circle"></i> Worker STOPPED';
        }
        
        const detailsEl = document.getElementById('worker-details');
        if (detailsEl && lastHeartbeat) {
            const timeAgo = this.formatTimeAgo(heartbeatAge);
            detailsEl.textContent = `Last heartbeat: ${timeAgo}`;
        }
    }
    
    updateRecentBackups(backups) {
        const container = document.getElementById('recent-backups-list');
        
        if (!container) return;
        
        if (!backups || backups.length === 0) {
            container.innerHTML = '<p class="text-muted">No recent backups</p>';
            return;
        }
        
        container.innerHTML = backups.map(backup => {
            const statusClass = backup.status === 'success' ? 'success' : 
                               backup.status === 'failed' ? 'danger' : 'warning';
            const statusIcon = backup.status === 'success' ? 'check-circle' : 
                              backup.status === 'failed' ? 'times-circle' : 'spinner';
            
            const startedAt = new Date(backup.started_at).toLocaleString();
            const fileSize = backup.file_size ? this.formatBytes(backup.file_size) : '-';

            return `
                <div class="backup-item mb-2 p-2 border rounded">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-${statusClass}">
                                <i class="fas fa-${statusIcon}"></i> ${backup.status}
                            </span>
                            <strong class="ms-2">${backup.database_name}</strong>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">${startedAt}</small>
                            <br>
                            <small class="text-muted">${fileSize}</small>
                            ${backup.status === 'success' && backup.file_path ?
                                `<a href="download.php?file=${encodeURIComponent(backup.file_path)}"
                                    class="btn btn-sm btn-outline-primary ms-2">
                                    <i class="fas fa-download"></i>
                                </a>` : ''}
                        </div>
                    </div>
                    ${backup.error_message ?
                        `<div class="text-danger small mt-1">${backup.error_message}</div>` : ''}
                </div>
            `;
        }).join('');
    }

    updateConnectionStatus(status) {
        const badge = document.getElementById('connection-status');

        if (!badge) return;

        if (status === 'connected') {
            badge.className = 'badge bg-success position-fixed bottom-0 end-0 m-3';
            badge.innerHTML = '<i class="fas fa-wifi"></i> Connected';
        } else {
            badge.className = 'badge bg-danger position-fixed bottom-0 end-0 m-3';
            badge.innerHTML = '<i class="fas fa-wifi"></i> Disconnected - Reconnecting...';
        }
    }

    formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 Bytes';

        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];

        const i = Math.floor(Math.log(bytes) / Math.log(k));

        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    formatTimeAgo(seconds) {
        if (seconds < 60) return `${seconds}s ago`;
        if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
        if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
        return `${Math.floor(seconds / 86400)}d ago`;
    }

    start() {
        this.connectSSE();

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !this.isConnected) {
                this.connectSSE();
            }
        });
    }

    stop() {
        if (this.eventSource) {
            this.eventSource.close();
        }
        if (this.reconnectTimeout) {
            clearTimeout(this.reconnectTimeout);
        }
    }
}

const countdown = new BackupCountdown();
countdown.start();

