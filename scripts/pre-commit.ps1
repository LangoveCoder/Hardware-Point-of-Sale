$ErrorActionPreference = 'Stop'

Push-Location (Join-Path $PSScriptRoot '..')

try {
    composer run pre-commit
}
finally {
    Pop-Location
}
