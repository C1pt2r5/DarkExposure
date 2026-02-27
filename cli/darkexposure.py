#!/usr/bin/env python3
"""
DarkExposure CLI
Command-line interface for DarkExposure Dark Web Monitoring API
"""

import click
import json
import sys
import os
from typing import Optional
from datetime import datetime
from rich.console import Console
from rich.table import Table
from rich.panel import Panel
from rich.progress import Progress, SpinnerColumn, TextColumn

# Add SDK to path
sys.path.insert(0, os.path.join(os.path.dirname(__file__), '..', 'sdk', 'python'))

try:
    from darkexposure.client import DarkExposureClient, DarkExposureError
except ImportError:
    click.echo("Error: DarkExposure SDK not found. Please install it first.", err=True)
    sys.exit(1)

console = Console()

# Configuration
API_KEY = os.environ.get('DARKEPLOSURE_API_KEY')
BASE_URL = os.environ.get('DARKEPLOSURE_BASE_URL', 'https://api.darkexposure.io/api/v1')


def get_client():
    """Get authenticated client"""
    if not API_KEY:
        console.print("[red]Error: DARKEPLOSURE_API_KEY environment variable not set[/red]")
        sys.exit(1)
    return DarkExposureClient(api_key=API_KEY, base_url=BASE_URL)


def print_json(data):
    """Print JSON data"""
    console.print(json.dumps(data, indent=2))


@click.group()
@click.version_option(version='1.0.0', prog_name='DarkExposure CLI')
def cli():
    """DarkExposure - Dark Web Monitoring CLI Tool"""
    pass


# ==================== Leaks Commands ====================

@cli.group()
def leaks():
    """Manage leaks"""
    pass


@leaks.command('list')
@click.option('--severity', '-s', multiple=True, type=click.Choice(['low', 'medium', 'high', 'critical']))
@click.option('--status', '-t', multiple=True, type=click.Choice(['detected', 'confirmed', 'investigating', 'resolved', 'false_positive']))
@click.option('--date-from', '-d', help='Filter leaks from date (YYYY-MM-DD)')
@click.option('--date-to', '-D', help='Filter leaks to date (YYYY-MM-DD)')
@click.option('--search', '-q', help='Search query')
@click.option('--page', '-p', default=1, help='Page number')
@click.option('--per-page', '-P', default=15, help='Items per page')
@click.option('--json', 'json_output', is_flag=True, help='Output as JSON')
def list_leaks(severity, status, date_from, date_to, search, page, per_page, json_output):
    """List all leaks"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching leaks...", total=None)
        
        result = client.list_leaks(
            severity=list(severity) if severity else None,
            status=list(status) if status else None,
            date_from=date_from,
            date_to=date_to,
            search=search,
            page=page,
            per_page=per_page
        )
    
    if json_output:
        print_json(result)
        return
    
    data = result.get('data', [])
    meta = result.get('meta', {})
    
    table = Table(title=f"Leaks (Page {page}/{meta.get('last_page', 1)})")
    table.add_column("ID", style="cyan", no_wrap=True)
    table.add_column("Title", style="white")
    table.add_column("Severity", style="white")
    table.add_column("Status", style="white")
    table.add_column("Source", style="white")
    table.add_column("Detected", style="white")
    
    for leak in data:
        severity_color = {
            'low': 'green',
            'medium': 'yellow',
            'high': 'orange3',
            'critical': 'red'
        }.get(leak.get('severity', 'low'), 'white')
        
        status_color = {
            'detected': 'yellow',
            'confirmed': 'red',
            'investigating': 'orange3',
            'resolved': 'green',
            'false_positive': 'dim'
        }.get(leak.get('status', 'detected'), 'white')
        
        table.add_row(
            leak.get('id', '')[:8] + '...',
            leak.get('title', '')[:40],
            f"[{severity_color}]{leak.get('severity', 'N/A')}[/{severity_color}]",
            f"[{status_color}]{leak.get('status', 'N/A')}[/{status_color}]",
            leak.get('source', 'N/A')[:20],
            leak.get('detected_at', 'N/A')[:10] if leak.get('detected_at') else 'N/A'
        )
    
    console.print(table)
    console.print(f"\nTotal: {meta.get('total', 0)} leaks")


@leaks.command('get')
@click.argument('leak_id')
@click.option('--json', 'json_output', is_flag=True, help='Output as JSON')
def get_leak(leak_id, json_output):
    """Get leak details"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Fetching leak {leak_id}...", total=None)
        leak = client.get_leak(leak_id)
    
    if json_output:
        print_json(leak)
        return
    
    severity_color = {
        'low': 'green',
        'medium': 'yellow',
        'high': 'orange3',
        'critical': 'red'
    }.get(leak.get('severity', 'low'), 'white')
    
    panel = Panel(
        f"""[cyan]ID:[/cyan] {leak.get('id')}
[cyan]Title:[/cyan] {leak.get('title')}
[cyan]Severity:[/cyan] [{severity_color}]{leak.get('severity')}[/{severity_color}]
[cyan]Status:[/cyan] {leak.get('status')}
[cyan]Source:[/cyan] {leak.get('source')}
[cyan]URL:[/cyan] {leak.get('url', 'N/A')}
[cyan]Detected:[/cyan] {leak.get('detected_at')}
[cyan]Description:[/cyan]
{leak.get('description', 'No description')}""",
        title=f"Leak: {leak.get('title', leak_id)}",
        border_style=severity_color
    )
    console.print(panel)


@leaks.command('confirm')
@click.argument('leak_id')
def confirm_leak(leak_id):
    """Confirm a leak"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Confirming leak {leak_id}...", total=None)
        leak = client.confirm_leak(leak_id)
    
    console.print(f"[green]✓ Leak {leak_id} confirmed[/green]")


@leaks.command('resolve')
@click.argument('leak_id')
@click.option('--notes', '-n', help='Resolution notes')
def resolve_leak(leak_id, notes):
    """Resolve a leak"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Resolving leak {leak_id}...", total=None)
        leak = client.resolve_leak(leak_id, notes)
    
    console.print(f"[green]✓ Leak {leak_id} resolved[/green]")


# ==================== Targets Commands ====================

@cli.group()
def targets():
    """Manage monitoring targets"""
    pass


@targets.command('list')
@click.option('--page', '-p', default=1, help='Page number')
@click.option('--json', 'json_output', is_flag=True, help='Output as JSON')
def list_targets(page, json_output):
    """List all targets"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching targets...", total=None)
        result = client.list_targets(page=page)
    
    if json_output:
        print_json(result)
        return
    
    data = result.get('data', [])
    meta = result.get('meta', {})
    
    table = Table(title=f"Targets (Page {page}/{meta.get('last_page', 1)})")
    table.add_column("ID", style="cyan", no_wrap=True)
    table.add_column("Name", style="white")
    table.add_column("Type", style="white")
    table.add_column("Value", style="white")
    table.add_column("Status", style="white")
    table.add_column("Leaks", style="white")
    
    for target in data:
        status_color = {
            'active': 'green',
            'paused': 'yellow',
            'deleted': 'red'
        }.get(target.get('status', 'active'), 'white')
        
        table.add_row(
            target.get('id', '')[:8] + '...',
            target.get('name', '')[:30],
            target.get('type', 'N/A'),
            target.get('value', 'N/A')[:30],
            f"[{status_color}]{target.get('status')}[/{status_color}]",
            str(target.get('leak_count', 0))
        )
    
    console.print(table)
    console.print(f"\nTotal: {meta.get('total', 0)} targets")


@targets.command('create')
@click.option('--name', '-n', required=True, help='Target name')
@click.option('--type', '-t', type=click.Choice(['domain', 'email', 'username', 'phone', 'keyword', 'ip']), required=True, help='Target type')
@click.option('--value', '-v', required=True, help='Target value')
@click.option('--keywords', '-k', multiple=True, help='Keywords to monitor')
def create_target(name, type, value, keywords):
    """Create a new target"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Creating target...", total=None)
        target = client.create_target(
            name=name,
            type=type,
            value=value,
            keywords=list(keywords) if keywords else None
        )
    
    console.print(f"[green]✓ Target created: {target.get('id')}[/green]")
    console.print(f"  Name: {target.get('name')}")
    console.print(f"  Type: {target.get('type')}")
    console.print(f"  Value: {target.get('value')}")


@targets.command('delete')
@click.argument('target_id')
@click.confirmation_option(prompt='Are you sure you want to delete this target?')
def delete_target(target_id):
    """Delete a target"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Deleting target {target_id}...", total=None)
        client.delete_target(target_id)
    
    console.print(f"[green]✓ Target {target_id} deleted[/green]")


# ==================== Webhooks Commands ====================

@cli.group()
def webhooks():
    """Manage webhooks"""
    pass


@webhooks.command('list')
@click.option('--json', 'json_output', is_flag=True, help='Output as JSON')
def list_webhooks(json_output):
    """List all webhooks"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching webhooks...", total=None)
        webhooks = client.list_webhooks()
    
    if json_output:
        print_json(webhooks)
        return
    
    table = Table(title="Webhooks")
    table.add_column("ID", style="cyan", no_wrap=True)
    table.add_column("Name", style="white")
    table.add_column("URL", style="white")
    table.add_column("Events", style="white")
    table.add_column("Status", style="white")
    
    for webhook in webhooks:
        status = 'Active' if webhook.get('is_active') else 'Inactive'
        status_color = 'green' if webhook.get('is_active') else 'red'
        
        table.add_row(
            webhook.get('id', '')[:8] + '...',
            webhook.get('name', '')[:20],
            webhook.get('url', '')[:40],
            ', '.join(webhook.get('events', []))[:30],
            f"[{status_color}]{status}[/{status_color}]"
        )
    
    console.print(table)


@webhooks.command('create')
@click.option('--name', '-n', required=True, help='Webhook name')
@click.option('--url', '-u', required=True, help='Webhook URL')
@click.option('--events', '-e', multiple=True, required=True, help='Events to subscribe to')
def create_webhook(name, url, events):
    """Create a webhook"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Creating webhook...", total=None)
        webhook = client.create_webhook(
            name=name,
            url=url,
            events=list(events)
        )
    
    console.print(f"[green]✓ Webhook created: {webhook.get('id')}[/green]")
    console.print(f"  Secret: [yellow]{webhook.get('secret')}[/yellow]")
    console.print("  [dim]Save this secret - it won't be shown again[/dim]")


@webhooks.command('test')
@click.argument('webhook_id')
def test_webhook(webhook_id):
    """Test a webhook"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Testing webhook {webhook_id}...", total=None)
        result = client.test_webhook(webhook_id)
    
    if result.get('success'):
        console.print(f"[green]✓ Webhook test successful[/green]")
    else:
        console.print(f"[red]✗ Webhook test failed: {result.get('message')}[/red]")


# ==================== Exports Commands ====================

@cli.group()
def exports():
    """Manage exports"""
    pass


@exports.command('create')
@click.option('--type', '-t', type=click.Choice(['leaks', 'targets', 'alerts', 'evidence', 'all']), required=True, help='Export type')
@click.option('--format', '-f', type=click.Choice(['json', 'csv', 'xml', 'pdf', 'excel']), required=True, help='Export format')
@click.option('--date-from', '-d', help='Filter from date')
@click.option('--date-to', '-D', help='Filter to date')
def create_export(type, format, date_from, date_to):
    """Create an export"""
    client = get_client()
    
    filters = {}
    if date_from:
        filters['date_from'] = date_from
    if date_to:
        filters['date_to'] = date_to
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Creating export...", total=None)
        export = client.create_export(
            export_type=type,
            format=format,
            filters=filters if filters else None
        )
    
    console.print(f"[green]✓ Export created: {export.get('id')}[/green]")
    console.print(f"  Status: {export.get('status')}")
    console.print("  Use 'exports download <id>' to download when ready")


@exports.command('list')
def list_exports():
    """List all exports"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching exports...", total=None)
        exports = client.list_exports()
    
    table = Table(title="Exports")
    table.add_column("ID", style="cyan", no_wrap=True)
    table.add_column("Type", style="white")
    table.add_column("Format", style="white")
    table.add_column("Status", style="white")
    table.add_column("Records", style="white")
    table.add_column("Created", style="white")
    
    for export in exports:
        status_color = {
            'pending': 'yellow',
            'processing': 'blue',
            'completed': 'green',
            'failed': 'red'
        }.get(export.get('status', 'pending'), 'white')
        
        table.add_row(
            export.get('id', '')[:8] + '...',
            export.get('type', 'N/A'),
            export.get('format', 'N/A'),
            f"[{status_color}]{export.get('status')}[/{status_color}]",
            str(export.get('records_count', 'N/A')),
            export.get('created_at', 'N/A')[:19] if export.get('created_at') else 'N/A'
        )
    
    console.print(table)


@exports.command('download')
@click.argument('export_id')
def download_export(export_id):
    """Get export download URL"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task(f"Getting download URL for {export_id}...", total=None)
        result = client.get_export_download_url(export_id)
    
    console.print(f"[green]Download URL:[/green] {result.get('download_url')}")
    console.print(f"[dim]Expires: {result.get('expires_at')}[/dim]")


# ==================== Stats Commands ====================

@cli.group()
def stats():
    """View statistics"""
    pass


@stats.command('overview')
def stats_overview():
    """View account overview"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching stats...", total=None)
        stats = client.get_stats_overview()
    
    panel = Panel(
        f"""[cyan]Total Targets:[/cyan] {stats.get('total_targets', 0)}
[cyan]Total Leaks:[/cyan] {stats.get('total_leaks', 0)}
[cyan]Critical Leaks:[/cyan] [red]{stats.get('critical_leaks', 0)}[/red]
[cyan]Resolved Leaks:[/cyan] [green]{stats.get('resolved_leaks', 0)}[/green]
[cyan]Last Detection:[/cyan] {stats.get('last_detection', 'N/A')}""",
        title="Account Overview",
        border_style="blue"
    )
    console.print(panel)


@stats.command('usage')
def stats_usage():
    """View API usage"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Fetching usage...", total=None)
        usage = client.get_stats_usage()
    
    api_usage = (usage.get('api_calls', 0) / usage.get('api_limit', 1)) * 100
    
    panel = Panel(
        f"""[cyan]API Calls:[/cyan] {usage.get('api_calls', 0)} / {usage.get('api_limit', 0)} ({api_usage:.1f}%)
[cyan]Storage Used:[/cyan] {usage.get('storage_used', 0)} / {usage.get('storage_limit', 0)} MB""",
        title="API Usage",
        border_style="blue"
    )
    console.print(panel)


# ==================== Auth Commands ====================

@cli.command()
def verify():
    """Verify API key"""
    client = get_client()
    
    with Progress(SpinnerColumn(), TextColumn("[progress.description]{task.description}"), console=console) as progress:
        progress.add_task("Verifying API key...", total=None)
        result = client.verify()
    
    if result.get('valid'):
        console.print(f"[green]✓ API key is valid[/green]")
        console.print(f"  Team: {result.get('team_name')}")
    else:
        console.print(f"[red]✗ API key is invalid[/red]")


if __name__ == '__main__':
    cli()