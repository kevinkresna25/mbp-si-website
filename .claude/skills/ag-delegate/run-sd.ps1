param(
  [Parameter(Mandatory)] [string]$Plan,     # docs/implementation/<file>.md
  [Parameter(Mandatory)] [string[]]$Items,  # task numbers (2, 3) or Review items (R1)
  [Parameter(Mandatory)] [string]$OutDir    # Claude's scratchpad
)
# SD coordinated by Claude: per item one fresh implementer conversation, then one fresh reviewer
# conversation. Stops at the first item that is not done or not approved.
$runAg = Join-Path $PSScriptRoot 'run-ag.ps1'
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null  # run-ag.ps1 resolves OutDir and fails if it is missing
function Read-AgResponse([string]$Path) {
  # AG sometimes emits the JSON twice (pretty, then one line); fall back to the last one-line object.
  if (-not (Test-Path $Path)) { return $null }
  try { return Get-Content $Path -Raw | ConvertFrom-Json } catch { }
  $line = Get-Content $Path | Where-Object { $_.Trim().StartsWith('{') -and $_.Trim().EndsWith('}') } | Select-Object -Last 1
  try { return $line | ConvertFrom-Json } catch { return $null }
}
foreach ($item in $Items) {
  $label = if ($item -match '^R\d+$') { $item } else { "Task $item" }
  $verb = if ($item -match '^R\d+$') { "Selesaikan butir Review $item" } else { "Kerjakan $label" }
  $slug = ($label -replace ' ', '').ToLower()
  "=== $label implementer"
  & $runAg -Name "$slug-impl" -OutDir $OutDir -Prompt "Pakai skill ag-execute. Rencana: $Plan. $verb."
  $impl = Read-AgResponse (Join-Path $OutDir "ag-$slug-impl.response.json")
  if (-not $impl -or $impl.status -ne 'done') { "STOP: $label implementer status=$($impl.status)"; break }
  "=== $label reviewer"
  & $runAg -Name "$slug-review" -OutDir $OutDir -Schema '.agents/skills/ag-execute/review-schema.json' `
    -Prompt "Pakai skill ag-execute. Rencana: $Plan. Review $label."
  $rev = Read-AgResponse (Join-Path $OutDir "ag-$slug-review.response.json")
  $important = @($rev.findings | Where-Object { $_.severity -eq 'Penting' }).Count
  if (-not $rev -or $rev.verdict -ne 'approve' -or $important -gt 0) {
    "STOP: $label review verdict=$($rev.verdict) penting=$important"; break
  }
}
'=== done'
