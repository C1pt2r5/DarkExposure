"""
DarkExposure Python SDK
Official SDK for the DarkExposure Dark Web Monitoring API
"""

import requests
from typing import Optional, List, Dict, Any, Literal
from dataclasses import dataclass
from enum import Enum
from datetime import datetime


class Severity(str, Enum):
    LOW = "low"
    MEDIUM = "medium"
    HIGH = "high"
    CRITICAL = "critical"


class LeakStatus(str, Enum):
    DETECTED = "detected"
    CONFIRMED = "confirmed"
    INVESTIGATING = "investigating"
    RESOLVED = "resolved"
    FALSE_POSITIVE = "false_positive"


class TargetType(str, Enum):
    DOMAIN = "domain"
    EMAIL = "email"
    USERNAME = "username"
    PHONE = "phone"
    KEYWORD = "keyword"
    IP = "ip"


class TargetStatus(str, Enum):
    ACTIVE = "active"
    PAUSED = "paused"
    DELETED = "deleted"


@dataclass
class Leak:
    id: str
    title: str
    source: str
    severity: Severity
    status: LeakStatus
    detected_at: datetime
    has_evidence: bool
    description: Optional[str] = None
    url: Optional[str] = None
    confirmed_at: Optional[datetime] = None
    resolved_at: Optional[datetime] = None
    target_id: Optional[str] = None
    created_at: Optional[datetime] = None
    updated_at: Optional[datetime] = None


@dataclass
class Target:
    id: str
    name: str
    type: TargetType
    value: str
    status: TargetStatus
    monitored_since: datetime
    keywords: List[str]
    leak_count: int
    last_checked_at: Optional[datetime] = None


@dataclass
class Webhook:
    id: str
    name: str
    url: str
    events: List[str]
    is_active: bool
    secret: str
    created_at: datetime


@dataclass
class Export:
    id: str
    type: str
    format: str
    status: str
    created_at: datetime
    file_path: Optional[str] = None
    file_name: Optional[str] = None
    file_size: Optional[int] = None
    records_count: Optional[int] = None
    completed_at: Optional[datetime] = None


class DarkExposureError(Exception):
    """Base exception for DarkExposure SDK errors"""
    def __init__(self, message: str, status_code: Optional[int] = None, errors: Optional[Dict] = None):
        super().__init__(message)
        self.status_code = status_code
        self.errors = errors or {}


class DarkExposureClient:
    """
    DarkExposure API Client
    
    Usage:
        client = DarkExposureClient(api_key="your-api-key")
        leaks = client.list_leaks(severity=["high", "critical"])
    """
    
    def __init__(
        self,
        api_key: str,
        base_url: str = "https://api.darkexposure.io/api/v1",
        timeout: int = 30
    ):
        self.api_key = api_key
        self.base_url = base_url.rstrip("/")
        self.timeout = timeout
        
        self.session = requests.Session()
        self.session.headers.update({
            "Authorization": f"Bearer {api_key}",
            "Content-Type": "application/json",
            "Accept": "application/json",
            "User-Agent": "DarkExposure-Python-SDK/1.0.0",
        })
    
    def _request(self, method: str, endpoint: str, **kwargs) -> Dict:
        """Make an HTTP request to the API"""
        url = f"{self.base_url}{endpoint}"
        kwargs.setdefault("timeout", self.timeout)
        
        response = self.session.request(method, url, **kwargs)
        
        if response.status_code >= 400:
            error_data = response.json() if response.content else {}
            raise DarkExposureError(
                message=error_data.get("message", "An error occurred"),
                status_code=response.status_code,
                errors=error_data.get("errors", {})
            )
        
        return response.json()
    
    # ==================== Leaks API ====================
    
    def list_leaks(
        self,
        severity: Optional[List[Severity]] = None,
        status: Optional[List[LeakStatus]] = None,
        date_from: Optional[str] = None,
        date_to: Optional[str] = None,
        target_id: Optional[str] = None,
        search: Optional[str] = None,
        page: int = 1,
        per_page: int = 15
    ) -> Dict[str, Any]:
        """List all leaks with optional filters"""
        params = {
            "page": page,
            "per_page": per_page,
        }
        
        if severity:
            params["severity[]"] = [s.value for s in severity]
        if status:
            params["status[]"] = [s.value for s in status]
        if date_from:
            params["date_from"] = date_from
        if date_to:
            params["date_to"] = date_to
        if target_id:
            params["target_id"] = target_id
        if search:
            params["search"] = search
            
        return self._request("GET", "/leaks", params=params)
    
    def get_leak(self, leak_id: str) -> Dict:
        """Get a specific leak by ID"""
        response = self._request("GET", f"/leaks/{leak_id}")
        return response.get("data", response)
    
    def search_leaks(self, query: str, **filters) -> Dict:
        """Search leaks"""
        data = {"query": query, **filters}
        return self._request("POST", "/leaks/search", json=data)
    
    def confirm_leak(self, leak_id: str) -> Dict:
        """Confirm a leak"""
        response = self._request("POST", f"/leaks/{leak_id}/confirm")
        return response.get("data", response)
    
    def resolve_leak(self, leak_id: str, notes: Optional[str] = None) -> Dict:
        """Resolve a leak"""
        response = self._request("POST", f"/leaks/{leak_id}/resolve", json={"notes": notes})
        return response.get("data", response)
    
    def mark_false_positive(self, leak_id: str, reason: str) -> Dict:
        """Mark a leak as false positive"""
        response = self._request("POST", f"/leaks/{leak_id}/false-positive", json={"reason": reason})
        return response.get("data", response)
    
    # ==================== Targets API ====================
    
    def list_targets(self, page: int = 1, per_page: int = 15) -> Dict:
        """List all targets"""
        return self._request("GET", "/targets", params={"page": page, "per_page": per_page})
    
    def get_target(self, target_id: str) -> Dict:
        """Get a specific target by ID"""
        response = self._request("GET", f"/targets/{target_id}")
        return response.get("data", response)
    
    def create_target(
        self,
        name: str,
        type: TargetType,
        value: str,
        keywords: Optional[List[str]] = None,
        metadata: Optional[Dict] = None
    ) -> Dict:
        """Create a new target"""
        data = {
            "name": name,
            "type": type.value,
            "value": value,
        }
        if keywords:
            data["keywords"] = keywords
        if metadata:
            data["metadata"] = metadata
            
        response = self._request("POST", "/targets", json=data)
        return response.get("data", response)
    
    def update_target(self, target_id: str, **kwargs) -> Dict:
        """Update a target"""
        response = self._request("PUT", f"/targets/{target_id}", json=kwargs)
        return response.get("data", response)
    
    def delete_target(self, target_id: str) -> None:
        """Delete a target"""
        self._request("DELETE", f"/targets/{target_id}")
    
    def pause_target(self, target_id: str) -> Dict:
        """Pause target monitoring"""
        response = self._request("POST", f"/targets/{target_id}/pause")
        return response.get("data", response)
    
    def resume_target(self, target_id: str) -> Dict:
        """Resume target monitoring"""
        response = self._request("POST", f"/targets/{target_id}/resume")
        return response.get("data", response)
    
    def get_target_leaks(self, target_id: str, page: int = 1, per_page: int = 15) -> Dict:
        """Get leaks for a target"""
        return self._request("GET", f"/targets/{target_id}/leaks", params={"page": page, "per_page": per_page})
    
    # ==================== Webhooks API ====================
    
    def list_webhooks(self) -> List[Dict]:
        """List all webhooks"""
        response = self._request("GET", "/webhooks")
        return response.get("data", [])
    
    def create_webhook(
        self,
        name: str,
        url: str,
        events: List[str],
        headers: Optional[Dict[str, str]] = None,
        is_active: bool = True
    ) -> Dict:
        """Create a webhook"""
        data = {
            "name": name,
            "url": url,
            "events": events,
            "is_active": is_active,
        }
        if headers:
            data["headers"] = headers
            
        response = self._request("POST", "/webhooks", json=data)
        return response.get("data", response)
    
    def update_webhook(self, webhook_id: str, **kwargs) -> Dict:
        """Update a webhook"""
        response = self._request("PUT", f"/webhooks/{webhook_id}", json=kwargs)
        return response.get("data", response)
    
    def delete_webhook(self, webhook_id: str) -> None:
        """Delete a webhook"""
        self._request("DELETE", f"/webhooks/{webhook_id}")
    
    def test_webhook(self, webhook_id: str) -> Dict:
        """Test a webhook"""
        return self._request("POST", f"/webhooks/{webhook_id}/test")
    
    # ==================== Exports API ====================
    
    def list_exports(self) -> List[Dict]:
        """List all exports"""
        response = self._request("GET", "/exports")
        return response.get("data", [])
    
    def create_export(
        self,
        export_type: Literal["leaks", "targets", "alerts", "evidence", "all"],
        format: Literal["json", "csv", "xml", "pdf", "excel"],
        filters: Optional[Dict] = None,
        notify_on_complete: bool = True
    ) -> Dict:
        """Create an export"""
        data = {
            "type": export_type,
            "format": format,
            "notify_on_complete": notify_on_complete,
        }
        if filters:
            data["filters"] = filters
            
        response = self._request("POST", "/exports", json=data)
        return response.get("data", response)
    
    def get_export(self, export_id: str) -> Dict:
        """Get export status"""
        response = self._request("GET", f"/exports/{export_id}")
        return response.get("data", response)
    
    def get_export_download_url(self, export_id: str) -> Dict:
        """Get export download URL"""
        return self._request("GET", f"/exports/{export_id}/download")
    
    def delete_export(self, export_id: str) -> None:
        """Delete an export"""
        self._request("DELETE", f"/exports/{export_id}")
    
    # ==================== Stats API ====================
    
    def get_stats_overview(self) -> Dict:
        """Get account overview stats"""
        response = self._request("GET", "/stats/overview")
        return response.get("data", response)
    
    def get_stats_usage(self) -> Dict:
        """Get usage stats"""
        response = self._request("GET", "/stats/usage")
        return response.get("data", response)
    
    # ==================== Utility Methods ====================
    
    def verify(self) -> Dict[str, Any]:
        """Verify API key and connection"""
        response = self._request("GET", "/user")
        return {
            "valid": True,
            "team_name": response.get("team", {}).get("name", "Unknown")
        }
    
    def health(self) -> Dict:
        """Get API health status"""
        return self._request("GET", "/health")
    
    def close(self):
        """Close the session"""
        self.session.close()
    
    def __enter__(self):
        return self
    
    def __exit__(self, exc_type, exc_val, exc_tb):
        self.close()