/**
 * DarkExposure JavaScript/TypeScript SDK
 * Official SDK for the DarkExposure Dark Web Monitoring API
 */

import axios, { AxiosInstance, AxiosRequestConfig, AxiosResponse } from 'axios';

// Types
export interface Leak {
  id: string;
  title: string;
  description?: string;
  source: string;
  url?: string;
  severity: 'low' | 'medium' | 'high' | 'critical';
  status: 'detected' | 'confirmed' | 'investigating' | 'resolved' | 'false_positive';
  detected_at: string;
  confirmed_at?: string;
  resolved_at?: string;
  target_id?: string;
  has_evidence: boolean;
  created_at: string;
  updated_at: string;
}

export interface Target {
  id: string;
  name: string;
  type: 'domain' | 'email' | 'username' | 'phone' | 'keyword' | 'ip';
  value: string;
  status: 'active' | 'paused' | 'deleted';
  monitored_since: string;
  last_checked_at?: string;
  keywords: string[];
  leak_count: number;
}

export interface Webhook {
  id: string;
  name: string;
  url: string;
  events: string[];
  is_active: boolean;
  secret: string;
  created_at: string;
}

export interface Alert {
  id: string;
  type: string;
  severity: 'low' | 'medium' | 'high' | 'critical';
  message: string;
  status: 'pending' | 'sent' | 'failed';
  channels: string[];
  created_at: string;
}

export interface SearchResult {
  data: Leak[];
  meta: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

export interface PaginationParams {
  page?: number;
  per_page?: number;
}

export interface LeakFilters extends PaginationParams {
  severity?: ('low' | 'medium' | 'high' | 'critical')[];
  status?: ('detected' | 'confirmed' | 'investigating' | 'resolved' | 'false_positive')[];
  date_from?: string;
  date_to?: string;
  target_id?: string;
  search?: string;
}

export interface TargetCreateParams {
  name: string;
  type: 'domain' | 'email' | 'username' | 'phone' | 'keyword' | 'ip';
  value: string;
  keywords?: string[];
  metadata?: Record<string, any>;
}

export interface WebhookCreateParams {
  name: string;
  url: string;
  events: string[];
  headers?: Record<string, string>;
  is_active?: boolean;
}

export interface ExportCreateParams {
  type: 'leaks' | 'targets' | 'alerts' | 'evidence' | 'all';
  format: 'json' | 'csv' | 'xml' | 'pdf' | 'excel';
  filters?: Record<string, any>;
  notify_on_complete?: boolean;
}

export interface Export {
  id: string;
  type: string;
  format: string;
  status: 'pending' | 'processing' | 'completed' | 'failed';
  file_path?: string;
  file_name?: string;
  file_size?: number;
  records_count?: number;
  created_at: string;
  completed_at?: string;
}

export class DarkExposureClient {
  private client: AxiosInstance;
  private apiKey: string;
  private baseUrl: string;

  constructor(apiKey: string, options: { baseUrl?: string; timeout?: number } = {}) {
    this.apiKey = apiKey;
    this.baseUrl = options.baseUrl || 'https://api.darkexposure.io/api/v1';

    this.client = axios.create({
      baseURL: this.baseUrl,
      timeout: options.timeout || 30000,
      headers: {
        'Authorization': `Bearer ${apiKey}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'User-Agent': 'DarkExposure-JS-SDK/1.0.0',
      },
    });

    // Add response interceptor for error handling
    this.client.interceptors.response.use(
      (response) => response,
      (error) => {
        if (error.response) {
          const { status, data } = error.response;
          return Promise.reject({
            status,
            message: data.message || 'An error occurred',
            errors: data.errors || {},
          });
        }
        return Promise.reject(error);
      }
    );
  }

  // ==================== Leaks API ====================

  /**
   * List all leaks with optional filters
   */
  async listLeaks(filters?: LeakFilters): Promise<SearchResult> {
    const response = await this.client.get('/leaks', { params: filters });
    return response.data;
  }

  /**
   * Get a specific leak by ID
   */
  async getLeak(id: string): Promise<Leak> {
    const response = await this.client.get(`/leaks/${id}`);
    return response.data.data;
  }

  /**
   * Search leaks
   */
  async searchLeaks(query: string, filters?: LeakFilters): Promise<SearchResult> {
    const response = await this.client.post('/leaks/search', { query, ...filters });
    return response.data;
  }

  /**
   * Update leak status
   */
  async updateLeak(id: string, data: Partial<Leak>): Promise<Leak> {
    const response = await this.client.put(`/leaks/${id}`, data);
    return response.data.data;
  }

  /**
   * Confirm a leak
   */
  async confirmLeak(id: string): Promise<Leak> {
    const response = await this.client.post(`/leaks/${id}/confirm`);
    return response.data.data;
  }

  /**
   * Resolve a leak
   */
  async resolveLeak(id: string, notes?: string): Promise<Leak> {
    const response = await this.client.post(`/leaks/${id}/resolve`, { notes });
    return response.data.data;
  }

  /**
   * Mark leak as false positive
   */
  async markFalsePositive(id: string, reason: string): Promise<Leak> {
    const response = await this.client.post(`/leaks/${id}/false-positive`, { reason });
    return response.data.data;
  }

  // ==================== Targets API ====================

  /**
   * List all targets
   */
  async listTargets(params?: PaginationParams): Promise<{ data: Target[]; meta: any }> {
    const response = await this.client.get('/targets', { params });
    return response.data;
  }

  /**
   * Get a specific target by ID
   */
  async getTarget(id: string): Promise<Target> {
    const response = await this.client.get(`/targets/${id}`);
    return response.data.data;
  }

  /**
   * Create a new target
   */
  async createTarget(data: TargetCreateParams): Promise<Target> {
    const response = await this.client.post('/targets', data);
    return response.data.data;
  }

  /**
   * Update a target
   */
  async updateTarget(id: string, data: Partial<Target>): Promise<Target> {
    const response = await this.client.put(`/targets/${id}`, data);
    return response.data.data;
  }

  /**
   * Delete a target
   */
  async deleteTarget(id: string): Promise<void> {
    await this.client.delete(`/targets/${id}`);
  }

  /**
   * Pause target monitoring
   */
  async pauseTarget(id: string): Promise<Target> {
    const response = await this.client.post(`/targets/${id}/pause`);
    return response.data.data;
  }

  /**
   * Resume target monitoring
   */
  async resumeTarget(id: string): Promise<Target> {
    const response = await this.client.post(`/targets/${id}/resume`);
    return response.data.data;
  }

  /**
   * Get leaks for a target
   */
  async getTargetLeaks(id: string, params?: PaginationParams): Promise<SearchResult> {
    const response = await this.client.get(`/targets/${id}/leaks`, { params });
    return response.data;
  }

  // ==================== Webhooks API ====================

  /**
   * List all webhooks
   */
  async listWebhooks(): Promise<Webhook[]> {
    const response = await this.client.get('/webhooks');
    return response.data.data;
  }

  /**
   * Create a webhook
   */
  async createWebhook(data: WebhookCreateParams): Promise<Webhook> {
    const response = await this.client.post('/webhooks', data);
    return response.data.data;
  }

  /**
   * Update a webhook
   */
  async updateWebhook(id: string, data: Partial<WebhookCreateParams>): Promise<Webhook> {
    const response = await this.client.put(`/webhooks/${id}`, data);
    return response.data.data;
  }

  /**
   * Delete a webhook
   */
  async deleteWebhook(id: string): Promise<void> {
    await this.client.delete(`/webhooks/${id}`);
  }

  /**
   * Test a webhook
   */
  async testWebhook(id: string): Promise<{ success: boolean; message: string; result: any }> {
    const response = await this.client.post(`/webhooks/${id}/test`);
    return response.data;
  }

  /**
   * Get webhook delivery history
   */
  async getWebhookDeliveries(id: string): Promise<any[]> {
    const response = await this.client.get(`/webhooks/${id}/deliveries`);
    return response.data.data;
  }

  // ==================== Alerts API ====================

  /**
   * List all alerts
   */
  async listAlerts(params?: PaginationParams): Promise<{ data: Alert[]; meta: any }> {
    const response = await this.client.get('/alerts', { params });
    return response.data;
  }

  /**
   * Get alert details
   */
  async getAlert(id: string): Promise<Alert> {
    const response = await this.client.get(`/alerts/${id}`);
    return response.data.data;
  }

  // ==================== Exports API ====================

  /**
   * List all exports
   */
  async listExports(): Promise<Export[]> {
    const response = await this.client.get('/exports');
    return response.data.data;
  }

  /**
   * Create an export
   */
  async createExport(data: ExportCreateParams): Promise<Export> {
    const response = await this.client.post('/exports', data);
    return response.data.data;
  }

  /**
   * Get export status
   */
  async getExport(id: string): Promise<Export> {
    const response = await this.client.get(`/exports/${id}`);
    return response.data.data;
  }

  /**
   * Get export download URL
   */
  async getExportDownloadUrl(id: string): Promise<{ download_url: string; expires_at: string }> {
    const response = await this.client.get(`/exports/${id}/download`);
    return response.data;
  }

  /**
   * Delete an export
   */
  async deleteExport(id: string): Promise<void> {
    await this.client.delete(`/exports/${id}`);
  }

  // ==================== Stats API ====================

  /**
   * Get account overview stats
   */
  async getStatsOverview(): Promise<{
    total_targets: number;
    total_leaks: number;
    critical_leaks: number;
    resolved_leaks: number;
    last_detection?: string;
  }> {
    const response = await this.client.get('/stats/overview');
    return response.data.data;
  }

  /**
   * Get usage stats
   */
  async getStatsUsage(): Promise<{
    api_calls: number;
    api_limit: number;
    storage_used: number;
    storage_limit: number;
  }> {
    const response = await this.client.get('/stats/usage');
    return response.data.data;
  }

  // ==================== Utility Methods ====================

  /**
   * Verify API key and connection
   */
  async verify(): Promise<{ valid: boolean; team_name: string }> {
    const response = await this.client.get('/user');
    return {
      valid: true,
      team_name: response.data.team?.name || 'Unknown',
    };
  }

  /**
   * Get API health status
   */
  async health(): Promise<{
    status: string;
    timestamp: string;
    version: string;
  }> {
    const response = await this.client.get('/health');
    return response.data;
  }
}

export default DarkExposureClient;