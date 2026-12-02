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
        versionName = "0.1.0-source"
    }
}
