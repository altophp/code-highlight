#!/usr/bin/env kotlin

@file:DependsOn("com.squareup.okhttp3:okhttp:4.12.0")

import java.io.File
import kotlin.system.exitProcess

plugins {
    kotlin("jvm") version "2.1.0"
    id("org.jetbrains.dokka") version "1.9.20"
    `java-library`
}

dependencies {
    implementation(kotlin("stdlib"))
    testImplementation("org.junit.jupiter:junit-jupiter:5.11.0")
}

tasks.test {
    useJUnitPlatform()
    maxParallelForks = Runtime.getRuntime().availableProcessors() / 2
}

val dir = File(args.firstOrNull() ?: ".")
if (!dir.isDirectory) {
    System.err.println("Not a directory: ${dir.path}")
    exitProcess(1)
}

dir.walkTopDown()
    .filter { it.extension == "kt" }
    .forEach { file -> println("${file.name}: ${file.readLines().size} lines") }
