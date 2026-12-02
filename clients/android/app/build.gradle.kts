plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

android {
    namespace = "ru.mis.paidomen"
    compileSdk = 35

    defaultConfig {
        applicationId = "ru.mis.paidomen"
        minSdk = 26
        targetSdk = 35
        versionCode = 1
        versionName = "2.8.1"
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }
}
