# Shared by setup.ps1 and dev.ps1.

# Pun ships Linux and macOS binaries only, so native Windows falls back to Composer.
# Both read the same composer.json, composer.lock and scripts.
function Get-PhpTool {
    foreach ($tool in 'pun', 'composer') {
        if (Get-Command $tool -ErrorAction SilentlyContinue) { return $tool }
    }
    throw 'Missing required tool: pun or composer'
}

# Arguments that run a composer.json script with the chosen tool.
function Get-RunArgs([string]$Script) {
    if ((Get-PhpTool) -eq 'pun') { return @('composer', 'run', $Script) }
    return @('run', $Script)
}
