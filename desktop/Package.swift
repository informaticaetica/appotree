// swift-tools-version: 5.9
import PackageDescription
let package = Package(name:"Appotree", platforms:[.macOS(.v14)],targets:[
    .executableTarget(name:"Appotree",path:".",exclude:["Info.plist","build.sh","Appotree.ico","Appotree.csproj","Windows.cs","setup.iss","build.ps1","Appotree.icns","README.md"],sources:["main.swift"],resources:[.copy("appotree.html")])
])
